<?php
/**
 * DESCOMPLICARRO — Walker de menu customizado.
 *
 * Reproduz exatamente o markup aprovado na V1 para cada item do menu
 * principal (<a class="site-nav__link">, com "is-current"/aria-current no
 * item ativo) usando o menu nativo do WordPress (Aparência → Menus), em vez
 * de deixar os links fixos no header.php. Sem isso, alterar o menu no
 * painel não refletiria no site.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DC_Nav_Walker extends Walker_Nav_Menu {

	/**
	 * Abre a lista de subitens (menu suspenso/acordeão) de um item de 1º
	 * nível. Só é chamado pelo WordPress quando esse item TEM filhos — itens
	 * sem submenu continuam exatamente como antes (sem nenhuma marcação a
	 * mais). O `id` bate com o `aria-controls` escrito em `start_el` para o
	 * item pai, para o JS poder relacionar botão ↔ painel sem adivinhar.
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$submenu_id = 'dc-submenu-' . $this->contador_submenu();
		$output    .= '<ul class="sub-menu" id="' . esc_attr( $submenu_id ) . '">';
	}

	public function end_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '</ul>';
	}

	/** Contador simples (um por instância do walker) para gerar ids únicos entre os submenus da mesma navegação. */
	private $indice_submenu = 0;
	private function contador_submenu() {
		return ++$this->indice_submenu;
	}

	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$classes   = array( 'site-nav__link' );
		// Links para âncora (ex.: CONTATO -> /#contato) nunca são o item "atual":
		// o WordPress às vezes marca current-menu-item para eles por compartilharem
		// a mesma URL base da página corrente, o que não deve acender o estado ativo.
		$is_anchor_link = strpos( $item->url, '#' ) !== false;
		$is_current = ! $is_anchor_link && ( in_array( 'current-menu-item', $item->classes, true ) || in_array( 'current_page_item', $item->classes, true ) );

		if ( $is_current ) {
			$classes[] = 'is-current';
		}

		// 0 === $depth: só itens de 1º nível podem ter submenu (não suportamos
		// mais de 2 níveis — não foi pedido, e simplificar evita um menu
		// suspenso dentro de outro).
		$tem_submenu = 0 === $depth && in_array( 'menu-item-has-children', $item->classes, true );

		$attrs  = ' href="' . esc_url( $item->url ) . '"';
		$attrs .= ' class="' . esc_attr( implode( ' ', $classes ) ) . '"';
		if ( $is_current ) {
			$attrs .= ' aria-current="page"';
		}

		$output .= '<li' . ( $tem_submenu ? ' class="menu-item-has-children"' : '' ) . '>';
		$output .= '<a' . $attrs . '>' . esc_html( $item->title ) . '</a>';

		if ( $tem_submenu ) {
			// O id real do <ul class="sub-menu"> só é conhecido quando start_lvl()
			// roda, LOGO DEPOIS deste <a> — o próximo índice gerado por
			// contador_submenu() é exatamente o que start_lvl vai usar.
			$proximo_id = 'dc-submenu-' . ( $this->indice_submenu + 1 );
			$output    .= '<button type="button" class="submenu-toggle" aria-haspopup="true" aria-expanded="false" aria-controls="' . esc_attr( $proximo_id ) . '" aria-label="Abrir submenu de ' . esc_attr( $item->title ) . '">'
				. '<span class="submenu-toggle__seta" aria-hidden="true"></span>'
				. '</button>';
		}
	}

	public function end_el( &$output, $item, $depth = 0, $args = null ) {
		$output .= '</li>';
	}
}

/**
 * Menu de fallback (usado apenas se nenhum menu tiver sido montado ainda em
 * Aparência → Menus) — reproduz exatamente os 7 itens e URLs da V1, para que
 * o site nunca fique sem navegação logo após a ativação do tema.
 */
function dc_fallback_menu() {
	$home_page       = get_page_by_path( 'home' );
	$sobre_page      = get_page_by_path( 'sobre-nos' );
	$motoristas_page = get_page_by_path( 'para-motoristas' );
	$oficinas_page   = get_page_by_path( 'para-oficinas' );
	$palestras_page  = get_page_by_path( 'palestras-workshops' );
	$emfoco_page     = get_page_by_path( 'em-foco' );

	$items = array(
		array( 'label' => 'HOME', 'url' => home_url( '/' ) ),
		array( 'label' => 'PARA MOTORISTAS', 'url' => $motoristas_page ? get_permalink( $motoristas_page ) : home_url( '/para-motoristas' ) ),
		array( 'label' => 'PALESTRAS & WORKSHOPS', 'url' => $palestras_page ? get_permalink( $palestras_page ) : home_url( '/palestras-workshops' ) ),
		array( 'label' => 'EM FOCO', 'url' => $emfoco_page ? get_permalink( $emfoco_page ) : home_url( '/em-foco' ) ),
		array( 'label' => 'SOBRE NÓS', 'url' => $sobre_page ? get_permalink( $sobre_page ) : home_url( '/sobre-nos' ) ),
		array( 'label' => 'CONTATO', 'url' => home_url( '/#contato' ) ),
	);
	// PARA OFICINAS só entra no fallback enquanto a página estiver ativa
	// (ver Configurações Descomplicarro → GI CONECTA).
	if ( dc_oficinas_pagina_ativa() ) {
		array_splice( $items, 2, 0, array( array( 'label' => 'PARA OFICINAS', 'url' => $oficinas_page ? get_permalink( $oficinas_page ) : home_url( '/para-oficinas' ) ) ) );
	}

	echo '<ul class="site-nav__list">';
	foreach ( $items as $item ) {
		$is_current = ( untrailingslashit( $item['url'] ) === untrailingslashit( home_url( add_query_arg( array(), $_SERVER['REQUEST_URI'] ) ) ) );
		$classes = 'site-nav__link' . ( $is_current ? ' is-current' : '' );
		printf(
			'<li><a href="%1$s" class="%2$s"%3$s>%4$s</a></li>',
			esc_url( $item['url'] ),
			esc_attr( $classes ),
			$is_current ? ' aria-current="page"' : '',
			esc_html( $item['label'] )
		);
	}
	echo '</ul>';
}
