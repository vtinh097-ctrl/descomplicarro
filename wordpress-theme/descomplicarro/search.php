<?php
/**
 * DESCOMPLICARRO — resultados de busca.
 *
 * Combina a busca nativa do WordPress (WP_Query com 's' — já respeita o
 * cadastro de cada CPT, então nunca traz currículos/vagas, conteúdo
 * administrativo ou qualquer página atualmente oculta) com o índice
 * estático de atalhos institucionais (inc/busca-estatica.php), para cobrir
 * também o conteúdo que só existe como texto fixo dentro dos templates das
 * páginas (MATCH Automotivo, GI CONECTA, DOMINIUM etc.).
 *
 * Reaproveita a linguagem visual dos cartões já usados em Em Foco
 * (.emfoco-card/.emfoco-grid) — nenhum componente visual novo foi criado.
 */
get_header();

$dc_termo = get_search_query();

$dc_posts = array();
while ( have_posts() ) {
	the_post();
	$dc_posts[] = get_post();
}

$dc_atalhos = dc_busca_estatica_resultados( $dc_termo );

$dc_total = count( $dc_posts ) + count( $dc_atalhos );
?>

  <section class="section section--abertura section--graphite" aria-labelledby="busca-heading">
    <div class="container section--abertura__inner">
      <div class="section-index" aria-hidden="true"><span>N.00</span><span class="section-index__line"></span><span>BUSCA</span></div>
      <div class="abertura__content">
        <h1 id="busca-heading" class="abertura__heading">
          <?php
          if ( $dc_termo !== '' ) {
            printf( 'Resultados para “%s”', esc_html( $dc_termo ) );
          } else {
            echo 'Buscar no DESCOMPLICARRO';
          }
          ?>
        </h1>
        <p class="abertura__paragraph">
          <?php
          if ( $dc_termo === '' ) {
            echo 'Digite um termo para buscar matérias, serviços e páginas do site.';
          } elseif ( $dc_total === 1 ) {
            echo '1 resultado encontrado.';
          } else {
            printf( '%d resultados encontrados.', $dc_total );
          }
          ?>
        </p>
      </div>
    </div>
  </section>

  <section class="section section--offwhite">
    <div class="container">
      <?php if ( $dc_termo !== '' && $dc_total === 0 ) : ?>
        <div class="busca-sem-resultado bloco-texto__col">
          <p>Nenhum resultado encontrado para “<?php echo esc_html( $dc_termo ); ?>”.</p>
          <p>Tente um termo mais simples, ou confira os principais serviços pelo menu no topo da página.</p>
        </div>
      <?php elseif ( $dc_total > 0 ) : ?>
        <div class="emfoco-grid">
          <?php foreach ( $dc_posts as $dc_post ) : ?>
            <?php dc_emfoco_card( $dc_post ); ?>
          <?php endforeach; ?>
          <?php foreach ( $dc_atalhos as $dc_item ) : ?>
            <a href="<?php echo esc_url( $dc_item['url'] ); ?>" class="emfoco-card">
              <span class="busca-resultado-tipo"><?php echo esc_html( $dc_item['tipo'] ); ?></span>
              <h3 class="emfoco-card__title"><?php echo esc_html( $dc_item['titulo'] ); ?></h3>
              <p class="emfoco-card__excerpt"><?php echo esc_html( $dc_item['descricao'] ); ?></p>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

<?php get_footer(); ?>
