<?php
/**
 * DESCOMPLICARRO — formulário de busca geral, usado por get_search_form()
 * dentro do painel de busca do cabeçalho (ver header.php/.search-panel).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<form role="search" method="get" class="searchform" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="dc-busca-campo">Buscar no site</label>
	<input type="search" id="dc-busca-campo" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="Buscar matérias, serviços, páginas...">
	<button type="submit" aria-label="Buscar">
		<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
			<circle cx="11" cy="11" r="7"></circle>
			<line x1="21" y1="21" x2="16.65" y2="16.65"></line>
		</svg>
	</button>
</form>
