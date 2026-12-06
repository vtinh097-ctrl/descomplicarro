<?php
/**
 * DESCOMPLICARRO — "Configurações Descomplicarro".
 * Página de opções nativa (Settings API do WordPress, sem plugin) com os
 * dados centralizados de contato/redes sociais/identidade visual. Qualquer
 * template que precisar de WhatsApp, e-mail ou redes sociais lê estes
 * valores via dc_option() (inc/helpers.php) — nunca hardcoded.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'dc_register_options_page' );
function dc_register_options_page() {
	add_menu_page(
		'Configurações Descomplicarro',
		'Configurações Descomplicarro',
		'manage_options',
		'dc-configuracoes',
		'dc_render_options_page',
		'dashicons-admin-generic',
		61
	);
}

add_action( 'admin_init', 'dc_register_options_settings' );
function dc_register_options_settings() {
	register_setting( 'dc_options_group', 'dc_options', 'dc_sanitize_options' );
}

function dc_sanitize_options( $input ) {
	$options_antigas = get_option( 'dc_options', array() );

	$clean = array();
	$text_fields = array( 'whatsapp', 'email', 'instagram', 'youtube', 'linkedin', 'tiktok', 'youtube_channel_id', 'youtube_playlist_id' );
	foreach ( $text_fields as $f ) {
		$clean[ $f ] = isset( $input[ $f ] ) ? sanitize_text_field( wp_unslash( $input[ $f ] ) ) : '';
	}
	$clean['youtube_playlist_id'] = trim( $clean['youtube_playlist_id'] );

	// Integração automática com o YouTube.
	$clean['youtube_auto_ativo'] = isset( $input['youtube_auto_ativo'] ) ? 1 : 0;
	$frequencia = isset( $input['youtube_frequencia'] ) ? sanitize_key( wp_unslash( $input['youtube_frequencia'] ) ) : 'daily';
	$clean['youtube_frequencia'] = in_array( $frequencia, array( 'hourly', 'sixhours', 'twelvehours', 'daily' ), true ) ? $frequencia : 'daily';
	$horario = isset( $input['youtube_horario'] ) ? sanitize_text_field( wp_unslash( $input['youtube_horario'] ) ) : '11:00';
	if ( ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $horario ) ) {
		add_settings_error( 'dc_options', 'youtube_horario_invalido', 'Horário de sincronização inválido — mantido o valor anterior.' );
		$horario = isset( $options_antigas['youtube_horario'] ) ? $options_antigas['youtube_horario'] : '11:00';
	}
	$clean['youtube_horario'] = $horario;

	// GI CONECTA.
	$clean['oficinas_credenciamento_url'] = isset( $input['oficinas_credenciamento_url'] ) ? esc_url_raw( wp_unslash( $input['oficinas_credenciamento_url'] ) ) : '';
	$clean['oficinas_pagina_ativa']       = isset( $input['oficinas_pagina_ativa'] ) ? 1 : 0;
	// E-mail: só grava se for um endereço válido (ou vazio — fica "pendente").
	if ( $clean['email'] !== '' && ! is_email( $clean['email'] ) ) {
		add_settings_error( 'dc_options', 'email_invalido', 'E-mail informado não é válido — não foi salvo.' );
		$clean['email'] = get_option( 'dc_options' )['email'] ?? '';
	}
	// WhatsApp: mantém somente dígitos (formato internacional, ex.: 5511999998888).
	if ( $clean['whatsapp'] !== '' ) {
		$clean['whatsapp'] = preg_replace( '/[^0-9]/', '', $clean['whatsapp'] );
	}
	foreach ( array( 'logo_principal', 'logo_alternativo', 'favicon', 'banner_institucional_imagem' ) as $img_field ) {
		$clean[ $img_field ] = isset( $input[ $img_field ] ) ? (int) $input[ $img_field ] : 0;
	}

	// Publicidade — banner institucional padrão.
	$clean['banner_institucional_url'] = isset( $input['banner_institucional_url'] ) ? esc_url_raw( wp_unslash( $input['banner_institucional_url'] ) ) : '';
	$clean['banner_institucional_alt'] = isset( $input['banner_institucional_alt'] ) ? sanitize_text_field( wp_unslash( $input['banner_institucional_alt'] ) ) : '';

	// Métricas e integrações — cada ID só é salvo se bater com o formato oficial da
	// própria ferramenta; formato errado não é gravado (evita código "fictício").
	$ga4 = isset( $input['ga4_id'] ) ? strtoupper( trim( wp_unslash( $input['ga4_id'] ) ) ) : '';
	if ( $ga4 !== '' && ! preg_match( '/^G-[A-Z0-9]{6,}$/', $ga4 ) ) {
		add_settings_error( 'dc_options', 'ga4_invalido', 'ID do Google Analytics 4 inválido (formato esperado: G-XXXXXXXXXX) — não foi salvo.' );
		$ga4 = get_option( 'dc_options' )['ga4_id'] ?? '';
	}
	$clean['ga4_id'] = $ga4;

	$gtm = isset( $input['gtm_id'] ) ? strtoupper( trim( wp_unslash( $input['gtm_id'] ) ) ) : '';
	if ( $gtm !== '' && ! preg_match( '/^GTM-[A-Z0-9]{4,}$/', $gtm ) ) {
		add_settings_error( 'dc_options', 'gtm_invalido', 'ID do Google Tag Manager inválido (formato esperado: GTM-XXXXXXX) — não foi salvo.' );
		$gtm = get_option( 'dc_options' )['gtm_id'] ?? '';
	}
	$clean['gtm_id'] = $gtm;

	$clean['gsc_verificacao'] = isset( $input['gsc_verificacao'] ) ? sanitize_text_field( wp_unslash( $input['gsc_verificacao'] ) ) : '';
	$clean['metricas_ativo']  = isset( $input['metricas_ativo'] ) ? 1 : 0;

	// Reage a mudanças no identificador da playlist (invalida o cache de
	// vídeos antigo e sincroniza de novo na hora) e na frequência/horário/
	// ativação da integração (reagenda o WP-Cron) — ver inc/youtube.php.
	if ( function_exists( 'dc_youtube_reagir_a_mudanca_de_config' ) ) {
		dc_youtube_reagir_a_mudanca_de_config( $options_antigas, $clean );
	}

	return $clean;
}

function dc_render_options_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$options = get_option( 'dc_options', array() );
	$get = function ( $key ) use ( $options ) {
		return isset( $options[ $key ] ) ? $options[ $key ] : '';
	};
	?>
	<div class="wrap">
		<h1>Configurações Descomplicarro</h1>
		<p>Dados centralizados de contato, redes sociais e identidade visual. Alterar um valor aqui atualiza automaticamente todos os botões e links do site que o utilizam (footer, WhatsApp dos CTAs de orçamento, etc.).</p>
		<p><strong>Enquanto um dado oficial não for informado, deixe o campo em branco.</strong> O site usará um placeholder claramente identificado em vez de publicar um contato inválido.</p>

		<form method="post" action="options.php">
			<?php settings_fields( 'dc_options_group' ); ?>

			<h2>Contato</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="dc_whatsapp">WhatsApp oficial</label></th>
					<td>
						<input type="text" id="dc_whatsapp" name="dc_options[whatsapp]" value="<?php echo esc_attr( $get( 'whatsapp' ) ); ?>" class="regular-text" placeholder="Ex.: 5511999998888 (código do país + DDD + número, somente dígitos)" />
						<p class="description">Enquanto vazio, os botões de WhatsApp usam o placeholder <code>WHATSAPP_DESCOMPLICARRO</code> em vez de um número.</p>
					</td>
				</tr>
				<tr>
					<th><label for="dc_email">E-mail oficial</label></th>
					<td>
						<input type="email" id="dc_email" name="dc_options[email]" value="<?php echo esc_attr( $get( 'email' ) ); ?>" class="regular-text" placeholder="contato@descomplicarro.com.br" />
						<p class="description">Enquanto vazio, o botão E-mail do footer usa o placeholder <code>EMAIL_DESCOMPLICARRO</code>.</p>
					</td>
				</tr>
			</table>

			<h2>Redes sociais</h2>
			<table class="form-table" role="presentation">
				<tr><th><label for="dc_instagram">Instagram</label></th><td><input type="url" id="dc_instagram" name="dc_options[instagram]" value="<?php echo esc_attr( $get( 'instagram' ) ); ?>" class="regular-text" placeholder="https://instagram.com/..." /></td></tr>
				<tr><th><label for="dc_youtube">YouTube (URL do canal)</label></th><td><input type="url" id="dc_youtube" name="dc_options[youtube]" value="<?php echo esc_attr( $get( 'youtube' ) ); ?>" class="regular-text" placeholder="https://youtube.com/@..." /></td></tr>
				<tr><th><label for="dc_youtube_channel_id">Identificador do canal do YouTube</label></th><td><input type="text" id="dc_youtube_channel_id" name="dc_options[youtube_channel_id]" value="<?php echo esc_attr( $get( 'youtube_channel_id' ) ); ?>" class="regular-text" placeholder="UCxxxxxxxxxxxxxxxxxxxxxx" /><p class="description">Apenas referência — a integração automática de vídeos (abaixo) usa o identificador da PLAYLIST, não este.</p></td></tr>
				<tr><th><label for="dc_linkedin">LinkedIn</label></th><td><input type="url" id="dc_linkedin" name="dc_options[linkedin]" value="<?php echo esc_attr( $get( 'linkedin' ) ); ?>" class="regular-text" placeholder="https://linkedin.com/company/..." /></td></tr>
				<tr><th><label for="dc_tiktok">TikTok</label></th><td><input type="url" id="dc_tiktok" name="dc_options[tiktok]" value="<?php echo esc_attr( $get( 'tiktok' ) ); ?>" class="regular-text" placeholder="https://tiktok.com/@..." /></td></tr>
			</table>

			<h2>Integração automática com o YouTube</h2>
			<p class="description">Exibe automaticamente, na Home e na página Em Foco, os vídeos convencionais mais recentes de uma PLAYLIST do canal oficial — nunca os Shorts, que não entram nessa playlist. Enquanto a playlist não tiver vídeos convencionais adicionados a ela no próprio YouTube, nada aparece aqui mudará o site.</p>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="dc_youtube_auto_ativo">Integração automática</label></th>
					<td>
						<label><input type="checkbox" id="dc_youtube_auto_ativo" name="dc_options[youtube_auto_ativo]" value="1" <?php checked( $get( 'youtube_auto_ativo' ), 1 ); ?> /> Ativar busca automática de vídeos</label>
						<p class="description">Desativada: o site volta a usar somente os 3 vídeos cadastrados manualmente no editor da Home (ver "N.03 — No YouTube" lá). Nada é apagado ao desativar.</p>
					</td>
				</tr>
				<tr>
					<th><label for="dc_youtube_playlist_id">Identificador da playlist</label></th>
					<td>
						<input type="text" id="dc_youtube_playlist_id" name="dc_options[youtube_playlist_id]" value="<?php echo esc_attr( $get( 'youtube_playlist_id' ) ); ?>" class="regular-text" placeholder="PLxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx" />
						<p class="description">Crie no YouTube Studio uma playlist pública reunindo só os vídeos convencionais (reviews, procedimentos técnicos, entrevistas, coberturas etc.) — nunca Shorts. Copie o identificador dela aqui (começa com "PL"). Adicionar um vídeo novo à playlist é o suficiente para ele entrar no site na próxima sincronização.</p>
					</td>
				</tr>
				<tr>
					<th><label for="dc_youtube_frequencia">Frequência de atualização</label></th>
					<td>
						<?php $frequencia_atual = $get( 'youtube_frequencia' ) ?: 'daily'; ?>
						<select id="dc_youtube_frequencia" name="dc_options[youtube_frequencia]">
							<option value="hourly" <?php selected( $frequencia_atual, 'hourly' ); ?>>A cada hora</option>
							<option value="sixhours" <?php selected( $frequencia_atual, 'sixhours' ); ?>>A cada 6 horas</option>
							<option value="twelvehours" <?php selected( $frequencia_atual, 'twelvehours' ); ?>>A cada 12 horas</option>
							<option value="daily" <?php selected( $frequencia_atual, 'daily' ); ?>>Diariamente (recomendado)</option>
						</select>
					</td>
				</tr>
				<tr>
					<th><label for="dc_youtube_horario">Horário da sincronização diária</label></th>
					<td>
						<input type="time" id="dc_youtube_horario" name="dc_options[youtube_horario]" value="<?php echo esc_attr( $get( 'youtube_horario' ) ?: '11:00' ); ?>" />
						<p class="description">Horário de Brasília (America/Sao_Paulo). Usado apenas quando a frequência acima é "Diariamente".</p>
					</td>
				</tr>
			</table>

			<?php if ( function_exists( 'dc_youtube_render_status_panel' ) ) : ?>
				<?php dc_youtube_render_status_panel(); ?>
			<?php endif; ?>

			<h2>GI CONECTA</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="dc_oficinas_credenciamento_url">URL do formulário de credenciamento de oficinas</label></th>
					<td>
						<input type="url" id="dc_oficinas_credenciamento_url" name="dc_options[oficinas_credenciamento_url]" value="<?php echo esc_attr( $get( 'oficinas_credenciamento_url' ) ); ?>" class="regular-text" placeholder="https://docs.google.com/forms/..." />
						<p class="description">Usada pelo botão "QUERO CREDENCIAR MINHA OFICINA" em Para Motoristas e no rodapé do site. Em branco, usa o formulário oficial já configurado.</p>
					</td>
				</tr>
				<tr>
					<th><label for="dc_oficinas_pagina_ativa">Página Para Oficinas</label></th>
					<td>
						<label><input type="checkbox" id="dc_oficinas_pagina_ativa" name="dc_options[oficinas_pagina_ativa]" value="1" <?php checked( $get( 'oficinas_pagina_ativa' ), 1 ); ?> /> Página ativa e visível publicamente</label>
						<p class="description">Desmarcada: a página fica temporariamente fora do ar (reformulação) — o conteúdo é preservado, some do menu e dos links da Home, e o endereço direto retorna "página não encontrada". Marque e salve para reativá-la, sem precisar editar nenhum arquivo.</p>
					</td>
				</tr>
			</table>

			<h2>Identidade visual</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th>Logotipo principal</th>
					<td><?php dc_options_image_field( 'logo_principal', $get( 'logo_principal' ) ); ?></td>
				</tr>
				<tr>
					<th>Logotipo alternativo</th>
					<td><?php dc_options_image_field( 'logo_alternativo', $get( 'logo_alternativo' ) ); ?></td>
				</tr>
				<tr>
					<th>Favicon</th>
					<td><?php dc_options_image_field( 'favicon', $get( 'favicon' ) ); ?></td>
				</tr>
			</table>
			<p class="description">Enquanto nenhum logotipo for enviado, o site continua usando o monograma/wordmark de texto atual (idêntico ao aprovado na V1) — nada é substituído automaticamente por um espaço vazio.</p>

			<h2>Publicidade — banner institucional padrão</h2>
			<p class="description">Exibido automaticamente em qualquer espaço publicitário sempre que não houver campanha ativa cadastrada em "Publicidade" para aquela posição (ver menu Publicidade). Quando uma campanha termina, o site volta a mostrar este banner sozinho — não precisa fazer nada.</p>
			<table class="form-table" role="presentation">
				<tr>
					<th>Imagem do banner institucional</th>
					<td><?php dc_options_image_field( 'banner_institucional_imagem', $get( 'banner_institucional_imagem' ) ); ?></td>
				</tr>
				<tr>
					<th><label for="dc_banner_institucional_url">URL de destino</label></th>
					<td>
						<input type="url" id="dc_banner_institucional_url" name="dc_options[banner_institucional_url]" value="<?php echo esc_attr( $get( 'banner_institucional_url' ) ); ?>" class="regular-text" placeholder="https://wa.me/..." />
						<p class="description">Em branco, usa automaticamente o WhatsApp oficial cadastrado acima, com a mensagem "Olá! Quero anunciar no DESCOMPLICARRO.".</p>
					</td>
				</tr>
				<tr>
					<th><label for="dc_banner_institucional_alt">Texto alternativo da imagem</label></th>
					<td><input type="text" id="dc_banner_institucional_alt" name="dc_options[banner_institucional_alt]" value="<?php echo esc_attr( $get( 'banner_institucional_alt' ) ); ?>" class="regular-text" placeholder="Divulgue sua marca aqui" /></td>
				</tr>
			</table>
			<p class="description">Enquanto nenhuma imagem for enviada aqui, os espaços sem campanha ativa mostram o placeholder "PUBLICIDADE — ESPAÇO RESERVADO", como sempre mostraram.</p>

			<h2>Métricas e integrações</h2>
			<p class="description">Preparação para Google Analytics 4, Google Tag Manager e Google Search Console. Enquanto os identificadores não forem preenchidos aqui, nada é carregado no site.</p>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="dc_metricas_ativo">Status das integrações</label></th>
					<td>
						<label><input type="checkbox" id="dc_metricas_ativo" name="dc_options[metricas_ativo]" value="1" <?php checked( $get( 'metricas_ativo' ), 1 ); ?> /> Ativar GA4/GTM/GSC no site</label>
						<p class="description">
							<?php
							$ga4_ok = (bool) $get( 'ga4_id' );
							$gtm_ok = (bool) $get( 'gtm_id' );
							if ( $ga4_ok || $gtm_ok ) {
								echo 'Identificadores cadastrados: ' . esc_html( trim( ( $ga4_ok ? 'GA4 ' : '' ) . ( $gtm_ok ? 'GTM' : '' ) ) ) . '.';
							} else {
								echo 'Nenhum identificador cadastrado ainda — mesmo marcando esta caixa, nada é carregado enquanto os campos abaixo estiverem vazios.';
							}
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th><label for="dc_ga4_id">ID de medição do GA4</label></th>
					<td><input type="text" id="dc_ga4_id" name="dc_options[ga4_id]" value="<?php echo esc_attr( $get( 'ga4_id' ) ); ?>" class="regular-text" placeholder="G-XXXXXXXXXX" /></td>
				</tr>
				<tr>
					<th><label for="dc_gtm_id">ID do contêiner do GTM</label></th>
					<td><input type="text" id="dc_gtm_id" name="dc_options[gtm_id]" value="<?php echo esc_attr( $get( 'gtm_id' ) ); ?>" class="regular-text" placeholder="GTM-XXXXXXX" /></td>
				</tr>
				<tr>
					<th><label for="dc_gsc_verificacao">Código de verificação do Search Console</label></th>
					<td>
						<input type="text" id="dc_gsc_verificacao" name="dc_options[gsc_verificacao]" value="<?php echo esc_attr( $get( 'gsc_verificacao' ) ); ?>" class="regular-text" placeholder="conteúdo da metatag google-site-verification" />
						<p class="description">Cole apenas o código (o conteúdo da tag <code>&lt;meta name="google-site-verification" content="..."&gt;</code> fornecida pelo Search Console) — a tag é montada automaticamente.</p>
					</td>
				</tr>
			</table>
			<p class="description">Importante: GA4 e GTM juntos só devem medir pageviews uma vez — ver instruções de configuração entregues junto com esta atualização para não duplicar eventos/visualizações.</p>

			<?php submit_button( 'Salvar configurações' ); ?>
		</form>
	</div>
	<?php
}

function dc_options_image_field( $key, $attachment_id ) {
	$attachment_id = (int) $attachment_id;
	$url = $attachment_id ? wp_get_attachment_image_url( $attachment_id, 'medium' ) : '';
	echo '<div class="dc-image-field" data-key="dc_options[' . esc_attr( $key ) . ']">';
	echo '<div class="dc-image-preview" style="margin-bottom:6px;">';
	if ( $url ) {
		echo '<img src="' . esc_url( $url ) . '" style="max-width:160px;height:auto;display:block;border:1px solid #dcdcde;" />';
	}
	echo '</div>';
	printf( '<input type="hidden" class="dc-image-id" name="dc_options[%1$s]" value="%2$d" />', esc_attr( $key ), $attachment_id );
	echo '<button type="button" class="button dc-image-select">Selecionar imagem</button> ';
	echo '<button type="button" class="button dc-image-remove">Remover</button>';
	echo '</div>';
}
