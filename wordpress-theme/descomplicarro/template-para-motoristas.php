<?php
/**
 * Template Name: Para Motoristas
 * Reproduz fielmente a página Para Motoristas aprovada da V1.
 */
get_header();
?>

  <!-- BLOCO N.00 — ABERTURA -->
  <section class="section section--abertura section--graphite" aria-labelledby="motoristas-heading">
    <div class="container section--abertura__inner">
      <div class="section-index" aria-hidden="true"><span>N.00</span><span class="section-index__line"></span><span>ABERTURA</span></div>
      <div class="abertura__content">
        <h1 id="motoristas-heading" class="abertura__heading"><?php dc_text( 'dc_motoristas_titulo', 'INFORMAÇÃO PARA QUEM ESTÁ DO LADO DO VOLANTE.' ); ?></h1>
        <?php
        dc_paragraphs_lines( 'dc_motoristas_paragrafos', array(
          'Comprar um carro, escolher uma oficina, entender uma manutenção ou simplesmente saber se aquilo que estão dizendo sobre o seu veículo faz sentido.',
          'Quem dirige toma decisões o tempo todo — e nem sempre tem acesso às informações necessárias para tomar essas decisões com segurança.',
        ), null, 'abertura__paragraph' );
        ?>
        <p class="abertura__paragraph is-forte"><?php dc_text( 'dc_motoristas_forte', 'No DESCOMPLICARRO, transformamos conhecimento técnico em informação clara e útil para ajudar você a entender melhor o seu carro, fazer as perguntas certas e escolher com mais consciência.' ); ?></p>
      </div>
      <div class="abertura__figure">
        <img src="<?php echo esc_url( dc_image_url( 'dc_motoristas_imagem' ) ); ?>" alt="Fotografia editorial de um motorista — imagem oficial a ser adicionada posteriormente" class="abertura__image">
        <span class="abertura__frame-mark abertura__frame-mark--tl"></span>
        <span class="abertura__frame-mark abertura__frame-mark--br"></span>
        <?php dc_caption_html( 'dc_motoristas_imagem_legenda', 'Foto — experiência do motorista', 'figure-caption figure-caption--on-dark' ); ?>
      </div>
    </div>
  </section>

  <!-- BLOCO N.01 — CONHEÇA NOSSAS SOLUÇÕES -->
  <section class="section section--solucoes-nav section--offwhite" aria-labelledby="solucoes-heading">
    <div class="container">
      <div class="section-index"><span>N.01</span><span class="section-index__line"></span><span>NOSSAS SOLUÇÕES</span></div>
      <div class="section-heading-row"><h2 id="solucoes-heading" class="section-heading">CONHEÇA NOSSAS SOLUÇÕES</h2></div>
      <nav class="solucoes-nav" aria-label="Soluções para motoristas">
        <?php
        $dc_solucoes_nav = dc_repeater( 'dc_motoristas_solucoes_nav' );
        if ( empty( $dc_solucoes_nav ) ) {
          $dc_solucoes_nav = array(
            array( 'label' => 'MATCH AUTOMOTIVO', 'destino' => '#match-automotivo' ),
            array( 'label' => 'GI CONECTA', 'destino' => '#gi-conecta' ),
          );
        }
        foreach ( $dc_solucoes_nav as $dc_item ) {
          $dc_label   = isset( $dc_item['label'] ) ? $dc_item['label'] : '';
          $dc_destino = isset( $dc_item['destino'] ) ? $dc_item['destino'] : '';
          if ( $dc_label === '' || $dc_destino === '' ) {
            continue;
          }
          printf(
            '<a href="%1$s" class="btn-bracket"><span class="btn-bracket__bracket" aria-hidden="true">[</span><span class="btn-bracket__label">%2$s</span><span class="btn-bracket__bracket" aria-hidden="true">]</span></a>',
            esc_url( $dc_destino ),
            esc_html( $dc_label )
          );
        }
        ?>
      </nav>
    </div>
  </section>

  <?php if ( dc_section_active( 'dc_motoristas_ad1_ativo' ) ) : ?>
  <section class="ad-slot" aria-label="Espaço publicitário" data-ad-slot="motoristas-solucoes-match">
    <div class="container">
      <?php dc_ad_slot_unit( 'dc_motoristas_ad1', 'motoristas-solucoes-match' ); ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- BLOCO N.02 — NOSSAS MODALIDADES (Checklist Gratuito, Match Automotivo, Match Pró, Match Exclusive) -->
  <section id="match-automotivo" class="section section--modalidades section--offwhite" aria-labelledby="modalidades-heading">
    <svg class="section-bg-graphic" viewBox="0 0 1200 900" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
      <line x1="0" y1="120" x2="1200" y2="120" stroke="#252525" stroke-width="1" opacity="0.06"></line>
      <line x1="1040" y1="0" x2="1040" y2="900" stroke="#252525" stroke-width="1" opacity="0.06"></line>
      <circle cx="1040" cy="120" r="4" fill="#C65A32" opacity="0.55"></circle>
      <circle cx="60" cy="820" r="220" fill="none" stroke="#252525" stroke-width="1" opacity="0.07"></circle>
    </svg>
    <div class="container">
      <div class="section-index"><span>N.02</span><span class="section-index__line"></span><span>NOSSAS MODALIDADES</span></div>
      <div class="section-heading-row">
        <h2 id="modalidades-heading" class="section-heading"><?php dc_text( 'dc_modalidades_heading', 'ESCOLHA O FORMATO IDEAL PARA VOCÊ' ); ?></h2>
      </div>
      <?php $modalidades_intro = dc_field_raw( 'dc_modalidades_intro', 'Do material gratuito ao acompanhamento presencial: encontre o nível de orientação mais adequado para a sua decisão.' ); ?>
      <?php if ( $modalidades_intro ) : ?>
        <div class="bloco-texto__col"><p><?php echo esc_html( $modalidades_intro ); ?></p></div>
      <?php endif; ?>

      <div class="modalidades-grid">

        <!-- MODALIDADE 1 — CHECKLIST GRATUITO -->
        <div class="modalidade-card">
          <div class="modalidade-card__header">
            <span class="modalidade-card__preco modalidade-card__preco--gratuito">GRATUITO</span>
            <h3 class="modalidade-card__nome"><?php dc_text( 'dc_checklist_titulo', 'Checklist Antes de Comprar um Carro Usado' ); ?></h3>
          </div>
          <?php
          dc_paragraphs_lines( 'dc_checklist_desc', array(
            'Vai comprar um carro usado? Antes de fechar negócio, saiba o que observar.',
            'Um checklist prático para conferir documentos, identificar sinais de problemas, avaliar condições básicas do veículo e reconhecer situações que merecem atenção — antes, durante e depois da visita ao veículo.',
          ), null, 'modalidade-card__desc' );
          ?>
          <div class="modalidade-card__cta">
            <?php
            $checklist_pdf_id  = (int) dc_field_raw( 'dc_checklist_pdf', 0 );
            $checklist_pdf_url = $checklist_pdf_id ? wp_get_attachment_url( $checklist_pdf_id ) : '';
            ?>
            <a href="<?php echo $checklist_pdf_url ? esc_url( $checklist_pdf_url ) : '#'; ?>" class="btn-bracket" target="_blank" rel="noopener noreferrer">
              <span class="btn-bracket__bracket" aria-hidden="true">[</span>
              <span class="btn-bracket__label"><?php dc_text( 'dc_checklist_botao_label', 'ACESSAR CHECKLIST GRATUITO' ); ?></span>
              <span class="btn-bracket__bracket" aria-hidden="true">]</span>
            </a>
          </div>
        </div>

        <!-- MODALIDADE 2 — MATCH AUTOMOTIVO -->
        <div class="modalidade-card">
          <div class="modalidade-card__header">
            <span class="modalidade-card__preco"><?php dc_text( 'dc_match_preco', 'R$ 187,00' ); ?></span>
            <span class="perfil__role"><?php dc_text( 'dc_match_role', 'Consultoria' ); ?></span>
            <h3 id="match-heading" class="modalidade-card__nome"><?php dc_text( 'dc_match_nome', 'Match Automotivo' ); ?></h3>
          </div>
          <?php
          dc_paragraphs_lines( 'dc_match_texto', array(
            'O MATCH Automotivo é uma consultoria criada para ajudar o motorista a descobrir quais carros realmente combinam com sua vida.',
            'A análise considera 35 variáveis relacionadas ao perfil, rotina, necessidades, preferências e orçamento do cliente, indicando 3 opções de veículos que melhor se encaixam naquele perfil.',
          ), null, 'modalidade-card__desc' );
          ?>
          <div class="stat-grupo">
            <div class="stat-destaque">
              <span class="stat-destaque__numero"><?php dc_text( 'dc_match_stat1_numero', '35' ); ?></span>
              <span class="stat-destaque__label"><?php dc_text( 'dc_match_stat1_label', 'Variáveis analisadas' ); ?></span>
            </div>
            <div class="stat-destaque">
              <span class="stat-destaque__numero"><?php dc_text( 'dc_match_stat2_numero', '3' ); ?></span>
              <span class="stat-destaque__label"><?php dc_text( 'dc_match_stat2_label', 'Opções indicadas' ); ?></span>
            </div>
          </div>
          <p class="solucao__assinatura solucao__assinatura--card"><?php dc_text( 'dc_match_assinatura_parte1', 'O carro certo,' ); ?> <span><?php dc_text( 'dc_match_assinatura_parte2', 'para seu estilo de vida.' ); ?></span></p>
          <div class="modalidade-card__cta">
            <a href="<?php dc_url( 'dc_match_botao_url' ); ?>" class="btn-bracket" target="_blank" rel="noopener noreferrer">
              <span class="btn-bracket__bracket" aria-hidden="true">[</span>
              <span class="btn-bracket__label"><?php dc_text( 'dc_match_botao_label', 'QUERO ENCONTRAR MEU MATCH' ); ?></span>
              <span class="btn-bracket__bracket" aria-hidden="true">]</span>
            </a>
          </div>
        </div>

        <!-- MODALIDADE 3 — MATCH PRÓ -->
        <div class="modalidade-card modalidade-card--destaque">
          <span class="modalidade-card__selo">Atendimento personalizado</span>
          <div class="modalidade-card__header">
            <span class="modalidade-card__preco"><?php dc_text( 'dc_matchpro_preco', 'R$ 387,00' ); ?></span>
            <h3 class="modalidade-card__nome">Match Pró</h3>
          </div>
          <?php
          dc_paragraphs_lines( 'dc_matchpro_desc', array(
            'A escolha do seu próximo carro com orientação técnica personalizada.',
            'Você participa de uma consultoria individual por videochamada com Giovana Toso: preenchemos juntos o formulário de perfil, conversamos sobre suas necessidades e avaliamos as possibilidades mais adequadas à sua realidade, podendo ajustar as opções durante o atendimento.',
            'Depois da consultoria, você recebe os relatórios personalizados do MATCH Automotivo.',
          ), null, 'modalidade-card__desc' );
          ?>
          <?php dc_list_lines( 'dc_matchpro_beneficios', "Consultoria individual por videochamada.\nPreenchimento acompanhado do formulário.\nDiscussão e ajuste das recomendações.\nEntrega posterior dos relatórios do MATCH.", null, 'modalidade-card__beneficios' ); ?>
          <div class="modalidade-card__cta">
            <?php
            $matchpro_msg = dc_field_raw( 'dc_matchpro_whatsapp_mensagem', 'Olá! Tenho interesse no MATCH Pró, no valor de R$ 387,00. Gostaria de agendar minha consultoria e receber as orientações para pagamento.' );
            ?>
            <a href="<?php echo esc_url( dc_whatsapp_link( $matchpro_msg ) ); ?>" class="btn-bracket" target="_blank" rel="noopener noreferrer">
              <span class="btn-bracket__bracket" aria-hidden="true">[</span>
              <span class="btn-bracket__label"><?php dc_text( 'dc_matchpro_botao_label', 'AGENDAR MEU MATCH PRÓ' ); ?></span>
              <span class="btn-bracket__bracket" aria-hidden="true">]</span>
            </a>
          </div>
        </div>

        <!-- MODALIDADE 4 — MATCH EXCLUSIVE -->
        <div class="modalidade-card">
          <div class="modalidade-card__header">
            <span class="modalidade-card__preco modalidade-card__preco--orcamento"><?php dc_text( 'dc_matchexclusive_preco', 'SOB ORÇAMENTO' ); ?></span>
            <h3 class="modalidade-card__nome">Match Exclusive</h3>
          </div>
          <?php
          dc_paragraphs_lines( 'dc_matchexclusive_desc', array(
            'Da escolha do modelo à avaliação presencial: acompanhamento técnico para uma compra mais segura e consciente.',
            'Reúne a consultoria personalizada do MATCH Pró com o acompanhamento presencial de Giovana Toso na avaliação dos veículos selecionados por você, incluindo comparação técnica das condições avaliadas, recomendação fundamentada e apoio na negociação.',
          ), null, 'modalidade-card__desc' );
          ?>
          <?php dc_list_lines( 'dc_matchexclusive_beneficios', "Todos os serviços do MATCH Pró.\nPlanejamento das avaliações presenciais.\nAvaliação de até quatro veículos, conforme disponibilidade e viabilidade logística.\nComparação técnica das opções avaliadas.\nRecomendação do veículo mais viável, quando houver.\nApoio na negociação do valor de compra.", null, 'modalidade-card__beneficios' ); ?>
          <div class="modalidade-card__cta">
            <?php
            $matchexclusive_msg = dc_field_raw( 'dc_matchexclusive_whatsapp_mensagem', 'Olá! Tenho interesse no MATCH Exclusive. Gostaria de receber informações e solicitar um orçamento para acompanhamento na compra de um veículo.' );
            ?>
            <a href="<?php echo esc_url( dc_whatsapp_link( $matchexclusive_msg ) ); ?>" class="btn-bracket" target="_blank" rel="noopener noreferrer">
              <span class="btn-bracket__bracket" aria-hidden="true">[</span>
              <span class="btn-bracket__label"><?php dc_text( 'dc_matchexclusive_botao_label', 'SOLICITAR ORÇAMENTO' ); ?></span>
              <span class="btn-bracket__bracket" aria-hidden="true">]</span>
            </a>
          </div>
        </div>

      </div>

      <!-- INFORMAÇÕES COMPLEMENTARES — MATCH EXCLUSIVE -->
      <div class="modalidades-complementar">
        <p class="principios-list__eyebrow">Informações importantes — Match Exclusive</p>
        <?php
        dc_list_lines( 'dc_matchexclusive_info', "Serviço mediante orçamento personalizado.\nDeslocamento com saída de Curitiba/PR.\nPassagens aéreas, hospedagem, alimentação, transporte local e demais despesas necessárias serão consideradas no orçamento.\nA realização de até quatro avaliações no mesmo dia depende da localização e disponibilidade dos veículos.\nO serviço não garante aprovação de nenhum veículo nem obtenção de descontos na negociação.\nCaso nenhum veículo apresente condições satisfatórias, a recomendação poderá ser não realizar a compra.", null, 'modalidades-complementar__lista' );
        ?>
      </div>
    </div>
  </section>

  <!-- BLOCO N.03 — GI CONECTA -->
  <section id="gi-conecta" class="section section--gi-conecta section--graphite" aria-labelledby="gi-conecta-heading">
    <svg class="section-bg-graphic" viewBox="0 0 1200 900" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
      <line x1="1200" y1="140" x2="740" y2="140" stroke="#F4F1EA" stroke-width="1" opacity="0.09"></line>
      <line x1="740" y1="140" x2="740" y2="420" stroke="#F4F1EA" stroke-width="1" opacity="0.09"></line>
      <circle cx="740" cy="420" r="4" fill="#C65A32" opacity="0.55"></circle>
      <circle cx="1140" cy="800" r="220" fill="none" stroke="#F4F1EA" stroke-width="1" opacity="0.08"></circle>
    </svg>
    <div class="container">
      <div class="section-index section-index--on-dark"><span>N.03</span><span class="section-index__line"></span><span>GI CONECTA</span></div>
      <div class="perfil perfil--reverse">
        <div class="perfil__figure">
          <img src="<?php echo esc_url( dc_image_url( 'dc_gi_imagem' ) ); ?>" alt="Identidade visual do GI Conecta — imagem oficial a ser adicionada posteriormente" class="perfil__image">
          <span class="perfil__frame-mark perfil__frame-mark--tl" aria-hidden="true"></span>
          <span class="perfil__frame-mark perfil__frame-mark--br" aria-hidden="true"></span>
          <?php dc_caption_html( 'dc_gi_imagem_legenda', 'Identidade — GI Conecta', 'figure-caption figure-caption--on-dark' ); ?>
        </div>
        <div class="perfil__body">
          <span class="perfil__role"><?php dc_text( 'dc_gi_role', 'Curadoria de oficinas' ); ?></span>
          <h2 id="gi-conecta-heading" class="perfil__name"><?php dc_text( 'dc_gi_nome', 'GI Conecta' ); ?></h2>
          <?php
          dc_paragraphs_lines( 'dc_gi_texto', array(
            'Encontrar uma oficina não deveria depender apenas de indicação, proximidade ou quantidade de estrelas.',
            'O GI CONECTA será uma curadoria de oficinas construída para ajudar motoristas a encontrar empresas que demonstrem cuidado com atendimento, transparência e experiência do cliente.',
            'A proposta não é criar apenas uma lista de oficinas.',
            'É construir uma ferramenta que ajude o motorista a encontrar opções e tomar uma decisão mais consciente sobre onde levar seu carro.',
          ), null, 'perfil__text' );
          ?>
          <div class="destaque-linhas destaque-linhas--on-dark">
            <?php dc_paragraphs_lines( 'dc_gi_destaque', array( 'CURADORIA.', 'INFORMAÇÃO.', 'CONFIANÇA PARA ESCOLHER.' ) ); ?>
          </div>
          <div class="solucao__cta solucao__cta--multi">
            <a href="<?php echo esc_url( get_post_type_archive_link( 'oficina_gi' ) ); ?>" class="btn-bracket btn-bracket--on-dark">
              <span class="btn-bracket__bracket" aria-hidden="true">[</span>
              <span class="btn-bracket__label">ENCONTRE UMA OFICINA</span>
              <span class="btn-bracket__bracket" aria-hidden="true">]</span>
            </a>
            <a href="<?php echo esc_url( dc_oficinas_credenciamento_url() ); ?>" class="btn-bracket btn-bracket--on-dark" target="_blank" rel="noopener noreferrer">
              <span class="btn-bracket__bracket" aria-hidden="true">[</span>
              <span class="btn-bracket__label">QUERO CREDENCIAR MINHA OFICINA</span>
              <span class="btn-bracket__bracket" aria-hidden="true">]</span>
            </a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <?php if ( dc_section_active( 'dc_motoristas_ad2_ativo' ) ) : ?>
  <section class="ad-slot" aria-label="Espaço publicitário" data-ad-slot="motoristas-final">
    <div class="container">
      <?php dc_ad_slot_unit( 'dc_motoristas_ad2', 'motoristas-final' ); ?>
    </div>
  </section>
  <?php endif; ?>

<?php get_footer(); ?>
