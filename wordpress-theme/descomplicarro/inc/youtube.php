<?php
/**
 * DESCOMPLICARRO — integração automática com o YouTube.
 *
 * Fonte: RSS de uma PLAYLIST exclusiva (não do canal inteiro) — decisão
 * aprovada pelo cliente depois de confirmar que o feed do CANAL
 * (videos.xml?channel_id=...) não traz nenhum campo de duração nem
 * qualquer marcação que distinga um YouTube Short de um vídeo convencional.
 * Usando uma playlist mantida manualmente só com vídeos convencionais, a
 * exclusão dos Shorts é garantida por construção (o que não está na
 * playlist nunca aparece no site), sem heurística frágil nem requisição
 * extra por vídeo.
 *
 * Sem chave de API, sem plugin novo, sem serviço externo: o mesmo endpoint
 * público de RSS do YouTube, só que apontando para uma playlist
 * (videos.xml?playlist_id=...) em vez de um canal.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DC_YOUTUBE_CACHE_OPTION', 'dc_youtube_cache' );
define( 'DC_YOUTUBE_LOCK_TRANSIENT', 'dc_youtube_sync_lock' );
define( 'DC_YOUTUBE_CRON_HOOK', 'dc_youtube_sync_event' );

/* ==========================================================================
   LEITURA DE CONFIGURAÇÃO (Configurações Descomplicarro → Redes sociais)
   ========================================================================== */
function dc_youtube_integracao_ativa() {
	return (bool) dc_option( 'youtube_auto_ativo', 0 );
}

function dc_youtube_playlist_id() {
	return trim( (string) dc_option( 'youtube_playlist_id', '' ) );
}

function dc_youtube_frequencia() {
	$valor = dc_option( 'youtube_frequencia', 'daily' );
	return in_array( $valor, array( 'hourly', 'sixhours', 'twelvehours', 'daily' ), true ) ? $valor : 'daily';
}

function dc_youtube_horario_diario() {
	$valor = dc_option( 'youtube_horario', '11:00' );
	return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $valor ) ? $valor : '11:00';
}

/* ==========================================================================
   CACHE — única fonte de verdade para o que as páginas públicas exibem.
   NUNCA é lido/escrito fazendo uma requisição ao YouTube na hora do
   carregamento da página; só a sincronização (cron ou botão manual) grava
   aqui. Guarda sempre o ÚLTIMO RESULTADO VÁLIDO — uma falha de comunicação
   nunca apaga nem substitui por uma lista vazia (ver dc_youtube_sincronizar()).
   ========================================================================== */
function dc_youtube_cache() {
	$cache = get_option( DC_YOUTUBE_CACHE_OPTION, array() );
	return wp_parse_args( is_array( $cache ) ? $cache : array(), array(
		'videos'            => array(),
		'fonte_playlist_id' => '',
		'ultima_tentativa'  => 0,
		'ultimo_sucesso'    => 0,
		'ultimo_erro'       => '',
		'encontrados'       => 0,
	) );
}

function dc_youtube_salvar_cache( $cache ) {
	update_option( DC_YOUTUBE_CACHE_OPTION, $cache, false );
}

/**
 * Vídeos automáticos prontos para exibição (até 3) — usado diretamente por
 * Home e Em Foco. Array vazio sempre que a integração estiver desativada,
 * sem playlist configurada, ou sem nenhum resultado válido ainda.
 */
function dc_youtube_videos_automaticos() {
	if ( ! dc_youtube_integracao_ativa() || dc_youtube_playlist_id() === '' ) {
		return array();
	}
	$cache = dc_youtube_cache();
	return is_array( $cache['videos'] ) ? array_slice( $cache['videos'], 0, 3 ) : array();
}

/* ==========================================================================
   BUSCA E INTERPRETAÇÃO DO RSS
   ========================================================================== */
/**
 * @param string $playlist_id
 * @return array[]|WP_Error Lista de vídeos (pode ser vazia — playlist existe
 * e está sem vídeos, isso NÃO é erro) ou WP_Error em falha de comunicação /
 * resposta inválida.
 */
function dc_youtube_buscar_rss_playlist( $playlist_id ) {
	$url = 'https://www.youtube.com/feeds/videos.xml?playlist_id=' . rawurlencode( $playlist_id );

	$resposta = wp_remote_get( $url, array(
		'timeout'    => 15,
		'user-agent' => 'DESCOMPLICARRO/' . ( defined( 'DC_THEME_VERSION' ) ? DC_THEME_VERSION : '1.0' ) . ' (integração automática de vídeos; +' . home_url( '/' ) . ')',
	) );

	if ( is_wp_error( $resposta ) ) {
		return new WP_Error( 'dc_youtube_rede', 'Falha de comunicação com o YouTube: ' . $resposta->get_error_message() );
	}

	$codigo = wp_remote_retrieve_response_code( $resposta );
	if ( (int) $codigo !== 200 ) {
		return new WP_Error( 'dc_youtube_http', 'O YouTube respondeu com HTTP ' . $codigo . ' — confira se o identificador da playlist está correto e se ela é pública.' );
	}

	$corpo = wp_remote_retrieve_body( $resposta );
	if ( trim( (string) $corpo ) === '' ) {
		return new WP_Error( 'dc_youtube_vazio', 'O YouTube respondeu sem conteúdo.' );
	}

	libxml_use_internal_errors( true );
	$xml = simplexml_load_string( $corpo );
	libxml_clear_errors();
	// $xml === false cobre XML malformado; getName() !== 'feed' cobre o caso
	// de um documento XML/HTML sintaticamente válido mas que não é o feed
	// esperado (ex.: uma página de erro) — sem essa segunda checagem, isso
	// seria lido como "feed válido, zero vídeos" e apagaria silenciosamente
	// os últimos vídeos válidos em cache.
	if ( $xml === false || $xml->getName() !== 'feed' ) {
		return new WP_Error( 'dc_youtube_formato', 'A resposta do YouTube não tem o formato esperado de feed — confira se o identificador da playlist está correto e se ela é pública.' );
	}

	$namespaces = $xml->getNamespaces( true );
	$ns_media   = isset( $namespaces['media'] ) ? $namespaces['media'] : 'http://search.yahoo.com/mrss/';
	$ns_yt      = isset( $namespaces['yt'] ) ? $namespaces['yt'] : 'http://www.youtube.com/xml/schemas/2015';

	$videos = array();
	if ( isset( $xml->entry ) ) {
		foreach ( $xml->entry as $entry ) {
			$media_children = $entry->children( $ns_media );
			$yt_children    = $entry->children( $ns_yt );

			$video_id = (string) $yt_children->videoId;
			$titulo   = (string) $entry->title;
			// Entrada incompleta (ex.: vídeo removido/privado desde a publicação
			// na playlist) é só ignorada — nunca derruba a sincronização inteira.
			if ( $video_id === '' || $titulo === '' ) {
				continue;
			}

			$thumbnail = '';
			$resumo    = '';
			if ( isset( $media_children->group ) ) {
				$grupo = $media_children->group;
				if ( isset( $grupo->thumbnail ) ) {
					$attrs     = $grupo->thumbnail->attributes();
					$thumbnail = isset( $attrs['url'] ) ? (string) $attrs['url'] : '';
				}
				if ( isset( $grupo->description ) ) {
					$resumo = (string) $grupo->description;
				}
			}

			$publicado_em = (string) $entry->published;
			$timestamp    = $publicado_em !== '' ? strtotime( $publicado_em ) : 0;

			$videos[] = array(
				'titulo'         => sanitize_text_field( $titulo ),
				'url'            => 'https://www.youtube.com/watch?v=' . sanitize_text_field( $video_id ),
				'video_id'       => sanitize_text_field( $video_id ),
				'thumbnail'      => $thumbnail !== '' ? esc_url_raw( $thumbnail ) : '',
				'resumo'         => $resumo !== '' ? wp_trim_words( sanitize_text_field( $resumo ), 22, '…' ) : '',
				'data_timestamp' => (int) $timestamp,
				'data_formatada' => $timestamp ? date_i18n( 'd/m/Y', $timestamp ) : '',
			);
		}
	}

	// O feed de playlist já vem do mais recente para o mais antigo, mas
	// reordenamos por garantia — a ordem é o próprio critério de "os 3 mais
	// recentes" pedido na especificação.
	usort( $videos, function ( $a, $b ) {
		return $b['data_timestamp'] <=> $a['data_timestamp'];
	} );

	return $videos;
}

/* ==========================================================================
   SINCRONIZAÇÃO — chamada pelo cron e pelo botão "Atualizar agora". Nunca
   chamada durante o carregamento de uma página pública.
   ========================================================================== */
function dc_youtube_sincronizar() {
	if ( get_transient( DC_YOUTUBE_LOCK_TRANSIENT ) ) {
		$cache = dc_youtube_cache();
		$cache['ultima_tentativa'] = time();
		$cache['ultimo_erro']      = 'Sincronização ignorada: outra sincronização já estava em andamento.';
		dc_youtube_salvar_cache( $cache );
		return false;
	}
	set_transient( DC_YOUTUBE_LOCK_TRANSIENT, 1, 60 );

	$cache                     = dc_youtube_cache();
	$cache['ultima_tentativa'] = time();

	$playlist_id = dc_youtube_playlist_id();
	if ( ! dc_youtube_integracao_ativa() || $playlist_id === '' ) {
		$cache['ultimo_erro'] = $playlist_id === ''
			? 'Nenhum identificador de playlist configurado.'
			: 'Integração automática desativada.';
		dc_youtube_salvar_cache( $cache );
		delete_transient( DC_YOUTUBE_LOCK_TRANSIENT );
		return false;
	}

	$resultado = dc_youtube_buscar_rss_playlist( $playlist_id );

	if ( is_wp_error( $resultado ) ) {
		// Falha de comunicação/resposta inválida: preserva 'videos' como
		// estava — os últimos vídeos válidos continuam no ar normalmente.
		$cache['ultimo_erro'] = $resultado->get_error_message();
		dc_youtube_salvar_cache( $cache );
		delete_transient( DC_YOUTUBE_LOCK_TRANSIENT );
		return false;
	}

	// Sucesso — mesmo que a playlist esteja vazia (isso é um resultado
	// válido, não um erro, e deve refletir a realidade atual da playlist).
	$cache['videos']            = array_slice( $resultado, 0, 3 );
	$cache['encontrados']       = count( $resultado );
	$cache['fonte_playlist_id'] = $playlist_id;
	$cache['ultimo_sucesso']    = time();
	$cache['ultimo_erro']       = '';
	dc_youtube_salvar_cache( $cache );
	delete_transient( DC_YOUTUBE_LOCK_TRANSIENT );
	return true;
}
add_action( DC_YOUTUBE_CRON_HOOK, 'dc_youtube_sincronizar' );

/* ==========================================================================
   AGENDAMENTO (WP-Cron)
   Em vez de uma recorrência nativa (que soma o intervalo ao horário em que
   o WP-Cron de fato rodou — e pode não rodar exatamente às 11h se não
   houver visitas ao site naquele instante, acumulando desvio dia após dia),
   cada execução reagenda a PRÓXIMA como um evento único mirando o horário
   exato desejado. Isso também aplica qualquer mudança de frequência/horário
   feita no meio do caminho imediatamente na próxima execução, sem esperar
   um ciclo inteiro.
   ========================================================================== */
function dc_youtube_intervalo_segundos( $frequencia ) {
	switch ( $frequencia ) {
		case 'hourly':
			return HOUR_IN_SECONDS;
		case 'sixhours':
			return 6 * HOUR_IN_SECONDS;
		case 'twelvehours':
			return 12 * HOUR_IN_SECONDS;
		case 'daily':
		default:
			return DAY_IN_SECONDS;
	}
}

/** Próximo timestamp (unix/UTC) em que a sincronização deve rodar a partir de agora. */
function dc_youtube_proximo_horario() {
	$frequencia = dc_youtube_frequencia();

	if ( $frequencia === 'daily' ) {
		$fuso   = new DateTimeZone( 'America/Sao_Paulo' );
		$agora  = new DateTime( 'now', $fuso );
		list( $hora, $minuto ) = array_map( 'intval', explode( ':', dc_youtube_horario_diario() ) );
		$proximo = new DateTime( $agora->format( 'Y-m-d' ), $fuso );
		$proximo->setTime( $hora, $minuto, 0 );
		if ( $proximo <= $agora ) {
			$proximo->modify( '+1 day' );
		}
		return $proximo->getTimestamp();
	}

	return time() + dc_youtube_intervalo_segundos( $frequencia );
}

/**
 * Reagenda a sincronização a partir do estado ATUAL das configurações —
 * chamada (a) toda vez que uma sincronização agendada termina (para marcar
 * a próxima), e (b) sempre que a frequência/horário/ativação for alterada
 * pelo wp-admin. wp_clear_scheduled_hook() evita qualquer duplicação de
 * evento — nunca há mais de um agendado ao mesmo tempo.
 */
function dc_youtube_reagendar() {
	wp_clear_scheduled_hook( DC_YOUTUBE_CRON_HOOK );
	if ( ! dc_youtube_integracao_ativa() ) {
		return;
	}
	wp_schedule_single_event( dc_youtube_proximo_horario(), DC_YOUTUBE_CRON_HOOK );
}
// Prioridade 20: roda DEPOIS de dc_youtube_sincronizar() (prioridade padrão
// 10) no mesmo disparo do cron, sempre a partir do resultado mais recente.
add_action( DC_YOUTUBE_CRON_HOOK, 'dc_youtube_reagendar', 20 );

/**
 * Autocorreção — mesma lógica já usada em outras partes do tema (ver
 * inc/activation.php): nunca confiar só num evento agendado uma vez; se por
 * qualquer motivo o evento sumir (ex.: migração de hospedagem, correção de
 * horário do servidor) e a integração estiver ativa, reagenda sozinho.
 */
add_action( 'init', 'dc_youtube_garantir_agendamento' );
function dc_youtube_garantir_agendamento() {
	if ( dc_youtube_integracao_ativa() && ! wp_next_scheduled( DC_YOUTUBE_CRON_HOOK ) ) {
		dc_youtube_reagendar();
	}
}

add_action( 'after_switch_theme', 'dc_youtube_reagendar' );

/** Ao trocar de tema, nenhum evento órfão fica rodando no banco. */
add_action( 'switch_theme', 'dc_youtube_ao_desativar_tema' );
function dc_youtube_ao_desativar_tema() {
	wp_clear_scheduled_hook( DC_YOUTUBE_CRON_HOOK );
}

/* ==========================================================================
   REAÇÃO A MUDANÇAS DE CONFIGURAÇÃO (chamado por inc/options-page.php)
   ========================================================================== */
/**
 * Chamada pelo sanitizador de Configurações Descomplicarro logo após salvar,
 * comparando os valores antigos com os novos.
 */
function dc_youtube_reagir_a_mudanca_de_config( $antigo, $novo ) {
	$get = function ( $opts, $key, $default = '' ) {
		return isset( $opts[ $key ] ) ? $opts[ $key ] : $default;
	};

	$playlist_mudou = $get( $antigo, 'youtube_playlist_id' ) !== $get( $novo, 'youtube_playlist_id' );
	$agenda_mudou   = $get( $antigo, 'youtube_frequencia', 'daily' ) !== $get( $novo, 'youtube_frequencia', 'daily' )
		|| $get( $antigo, 'youtube_horario', '11:00' ) !== $get( $novo, 'youtube_horario', '11:00' )
		|| (int) $get( $antigo, 'youtube_auto_ativo', 0 ) !== (int) $get( $novo, 'youtube_auto_ativo', 0 );

	if ( $playlist_mudou ) {
		// Fonte diferente: os vídeos antigos não pertencem mais à playlist
		// configurada agora — nunca devem continuar aparecendo como se
		// fossem dela. Limpa e busca de novo imediatamente.
		$cache             = dc_youtube_cache();
		$cache['videos']   = array();
		$cache['encontrados'] = 0;
		dc_youtube_salvar_cache( $cache );
		dc_youtube_sincronizar();
	}

	if ( $agenda_mudou ) {
		dc_youtube_reagendar();
	}
}

/* ==========================================================================
   SINCRONIZAÇÃO MANUAL — botão "Atualizar vídeos do YouTube agora"
   ========================================================================== */
/* ==========================================================================
   PAINEL DE STATUS (Configurações Descomplicarro)
   ========================================================================== */
function dc_youtube_render_status_panel() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$cache       = dc_youtube_cache();
	$ativa       = dc_youtube_integracao_ativa();
	$playlist_id = dc_youtube_playlist_id();
	$proxima     = wp_next_scheduled( DC_YOUTUBE_CRON_HOOK );

	// Sempre em America/Sao_Paulo, de propósito — é o fuso em que o horário
	// de sincronização é configurado e entendido pelo cliente, independente
	// do fuso horário configurado em Configurações → Geral do WordPress
	// (que pode estar em UTC, como neste ambiente local).
	$formatar = function ( $timestamp ) {
		if ( ! $timestamp ) {
			return '—';
		}
		$dt = new DateTime( '@' . $timestamp );
		$dt->setTimezone( new DateTimeZone( 'America/Sao_Paulo' ) );
		return $dt->format( 'd/m/Y \à\s H:i' ) . ' (horário de Brasília)';
	};

	if ( ! $ativa ) {
		$status = 'Desativada — usando somente os vídeos manuais da Home.';
	} elseif ( $playlist_id === '' ) {
		$status = 'Ativa, mas sem identificador de playlist configurado — nenhum vídeo automático será exibido.';
	} elseif ( $cache['ultimo_sucesso'] ) {
		$status = 'Ativa e funcionando.';
	} else {
		$status = 'Ativa, aguardando a primeira sincronização bem-sucedida.';
	}
	?>
	<h3>Status da integração</h3>
	<table class="form-table" role="presentation">
		<tr><th>Status</th><td><?php echo esc_html( $status ); ?></td></tr>
		<tr><th>Última tentativa de sincronização</th><td><?php echo esc_html( $formatar( $cache['ultima_tentativa'] ) ); ?></td></tr>
		<tr><th>Última atualização bem-sucedida</th><td><?php echo esc_html( $formatar( $cache['ultimo_sucesso'] ) ); ?></td></tr>
		<tr><th>Próxima atualização prevista</th><td><?php echo esc_html( $ativa ? $formatar( $proxima ) : '—' ); ?></td></tr>
		<tr><th>Vídeos convencionais encontrados na playlist</th><td><?php echo (int) $cache['encontrados']; ?></td></tr>
		<tr><th>Vídeos exibidos no site</th><td><?php echo count( is_array( $cache['videos'] ) ? $cache['videos'] : array() ); ?></td></tr>
		<?php if ( $cache['ultimo_erro'] ) : ?>
		<tr><th>Última mensagem de erro</th><td style="color:#b32d2e;"><?php echo esc_html( $cache['ultimo_erro'] ); ?></td></tr>
		<?php endif; ?>
	</table>
	<?php
	// Um link (não um <form>) de propósito: esta função é chamada de DENTRO
	// do <form> principal de Configurações Descomplicarro — um <form> aninhado
	// dentro de outro não é HTML válido, e o navegador atribuiria o clique ao
	// formulário ERRADO (o de salvar configurações, não o de sincronizar).
	$url_sincronizar = wp_nonce_url(
		add_query_arg( 'action', 'dc_youtube_sync_agora', admin_url( 'admin-post.php' ) ),
		'dc_youtube_sync_agora'
	);
	?>
	<p><a href="<?php echo esc_url( $url_sincronizar ); ?>" class="button button-secondary">Atualizar vídeos do YouTube agora</a></p>
	<p class="description">O WP-Cron do WordPress só roda quando alguém acessa o site — se não houver nenhuma visita perto do horário programado, a sincronização ocorre no primeiro acesso seguinte a esse horário (normalmente uma diferença de minutos, pouco perceptível para um site com tráfego diário). Use o botão acima para sincronizar imediatamente, sem esperar.</p>
	<?php
}

add_action( 'admin_post_dc_youtube_sync_agora', 'dc_youtube_handle_sync_manual' );
function dc_youtube_handle_sync_manual() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Sem permissão para executar esta ação.', 403 );
	}
	check_admin_referer( 'dc_youtube_sync_agora' );

	dc_youtube_sincronizar();

	wp_safe_redirect( add_query_arg( array( 'page' => 'dc-configuracoes', 'dc_youtube_sync' => '1' ), admin_url( 'admin.php' ) ) );
	exit;
}
