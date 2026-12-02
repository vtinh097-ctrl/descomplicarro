<?php
/**
 * DESCOMPLICARRO — índice estático de busca.
 *
 * A busca nativa do WordPress (WP_Query com 's') só encontra o que está na
 * tabela de posts — e, por registro dos CPTs (public/publicly_queryable/
 * exclude_from_search), NUNCA encontra currículos, vagas ou qualquer outro
 * conteúdo privado (ver auditoria de segurança aprovada: isso já é garantido
 * pelo cadastro dos CPTs, sem precisar de nenhum filtro extra aqui).
 *
 * Mas uma boa parte do conteúdo institucional do site (MATCH Automotivo, GI
 * CONECTA, DOMINIUM, Empresas parceiras, Conhecimento técnico, Formatos,
 * Temas, os atalhos de Vagas & Currículos etc.) não é um post — é texto fixo
 * dentro dos templates PHP das páginas institucionais, então a busca nativa
 * nunca o encontraria sozinha. Este arquivo é só um índice curado, manual,
 * de "atalhos" para esse conteúdo — aponta para seções/URLs PÚBLICAS que já
 * existem, não cria nenhuma página nova nem expõe nada que já não estivesse
 * acessível a qualquer visitante.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @return array[] cada item: titulo, descricao, tipo (eyebrow exibido no
 * resultado), url (âncora ou URL completa de uma página já pública).
 */
function dc_busca_indice_estatico() {
	return array(
		array(
			'titulo'    => 'MATCH Automotivo',
			'descricao' => 'Checklist gratuito, Match Automotivo, Match Pró e Match Exclusive — avaliação veicular para motoristas antes de comprar um carro.',
			'tipo'      => 'Para Motoristas',
			'url'       => home_url( '/para-motoristas/#match-automotivo' ),
		),
		array(
			'titulo'    => 'Encontre uma oficina — GI CONECTA',
			'descricao' => 'Oficinas parceiras de confiança, indicadas para motoristas.',
			'tipo'      => 'Para Motoristas',
			'url'       => home_url( '/para-motoristas/#gi-conecta' ),
		),
		array(
			'titulo'    => 'Empresas parceiras',
			'descricao' => 'Empresas e profissionais parceiros do setor automotivo, recomendados pelo DESCOMPLICARRO.',
			'tipo'      => 'Para Oficinas',
			'url'       => home_url( '/para-oficinas/#ecossistema-heading' ),
		),
		array(
			'titulo'    => 'Conhecimento técnico',
			'descricao' => 'Matérias técnicas selecionadas para oficinas evoluírem o atendimento e o diagnóstico.',
			'tipo'      => 'Para Oficinas',
			'url'       => home_url( '/para-oficinas/#oficinas-tecnica-heading' ),
		),
		array(
			'titulo'    => 'Credencie sua oficina — GI CONECTA',
			'descricao' => 'Credenciamento de oficinas na rede de oficinas recomendadas GI CONECTA.',
			'tipo'      => 'Para Oficinas',
			'url'       => home_url( '/para-oficinas/#oficinas-gi-novo-heading' ),
		),
		array(
			'titulo'    => 'Seja uma empresa parceira',
			'descricao' => 'Seção de Novas Parcerias — para empresas que querem estabelecer uma parceria com o DESCOMPLICARRO.',
			'tipo'      => 'Para Oficinas',
			'url'       => home_url( '/para-oficinas/#oficinas-novas-parcerias-heading' ),
		),
		array(
			'titulo'    => 'Formatos de contratação',
			'descricao' => 'Formatos disponíveis para contratar palestras e workshops do DESCOMPLICARRO.',
			'tipo'      => 'Palestras & Workshops',
			'url'       => home_url( '/palestras-workshops/#formatos-heading' ),
		),
		array(
			'titulo'    => 'Temas disponíveis',
			'descricao' => 'Territórios de atuação e temas disponíveis para palestras e workshops.',
			'tipo'      => 'Palestras & Workshops',
			'url'       => home_url( '/palestras-workshops/#temas-heading' ),
		),
		array(
			'titulo'    => 'DOMINIUM',
			'descricao' => 'Metodologia própria de formação técnica e comportamental do DESCOMPLICARRO.',
			'tipo'      => 'Palestras & Workshops',
			'url'       => home_url( '/palestras-workshops/#dominium-heading' ),
		),
		array(
			'titulo'    => 'Buscar vagas',
			'descricao' => 'Vagas em aberto no setor automotivo.',
			'tipo'      => 'Vagas & Currículos',
			'url'       => home_url( '/oportunidades-automotivas/#busca-vagas' ),
		),
		array(
			'titulo'    => 'Buscar profissionais',
			'descricao' => 'Currículos disponíveis de profissionais do setor automotivo.',
			'tipo'      => 'Vagas & Currículos',
			'url'       => home_url( '/oportunidades-automotivas/#busca-curriculos' ),
		),
		array(
			'titulo'    => 'Cadastrar currículo',
			'descricao' => 'Cadastre seu currículo e apareça para oficinas e empresas do setor automotivo.',
			'tipo'      => 'Vagas & Currículos',
			'url'       => home_url( '/oportunidades-automotivas/?dco_acao=cadastrar_curriculo' ),
		),
		array(
			'titulo'    => 'Publicar uma vaga',
			'descricao' => 'Publique uma vaga de emprego no setor automotivo.',
			'tipo'      => 'Vagas & Currículos',
			'url'       => home_url( '/oportunidades-automotivas/?dco_acao=cadastrar_vaga' ),
		),
		array(
			'titulo'    => 'Gerenciar meu cadastro',
			'descricao' => 'Renove, atualize ou exclua seu currículo ou vaga já cadastrados.',
			'tipo'      => 'Vagas & Currículos',
			'url'       => home_url( '/oportunidades-automotivas/?dco_acao=solicitar_gestao' ),
		),
	);
}

/**
 * Editorias do Em Foco (Notícias, Reviews, Guias, Técnica, Bastidores) —
 * cada uma é uma categoria nativa do WordPress, então é encontrada
 * corretamente como "categoria" por quem busca o nome dela; aqui só
 * garantimos que o NOME da editoria por si só (sem citar matérias
 * específicas) também aparece como atalho direto para a página da editoria.
 */
function dc_busca_indice_editorias() {
	$itens = array();
	foreach ( dc_emfoco_categorias() as $slug => $info ) {
		$termo = get_category_by_slug( $slug );
		if ( ! $termo ) {
			continue;
		}
		$itens[] = array(
			'titulo'    => $info['label'],
			'descricao' => $info['assinatura'],
			'tipo'      => 'Em Foco',
			'url'       => get_category_link( $termo ),
		);
	}
	return $itens;
}

/**
 * Compara ignorando acento/maiúsculas (remove_accents() já é nativo do
 * WordPress) — assim "credencie" encontra "Credencie", "oficina" encontra
 * "GI CONECTA — credencie sua OFICINA" etc.
 */
function dc_busca_normalizar( $texto ) {
	return mb_strtolower( remove_accents( $texto ), 'UTF-8' );
}

/**
 * @param string $termo termo de busca já digitado pelo visitante (bruto, sem sanitizar).
 * @return array[] itens do índice estático cujo título/descrição/tipo contém o termo.
 */
function dc_busca_estatica_resultados( $termo ) {
	$termo = trim( (string) $termo );
	if ( $termo === '' ) {
		return array();
	}
	$termo_normalizado = dc_busca_normalizar( $termo );
	$resultados = array();
	$indice     = array_merge( dc_busca_indice_estatico(), dc_busca_indice_editorias() );
	foreach ( $indice as $item ) {
		$alvo = dc_busca_normalizar( $item['titulo'] . ' ' . $item['descricao'] . ' ' . $item['tipo'] );
		if ( strpos( $alvo, $termo_normalizado ) !== false ) {
			$resultados[] = $item;
		}
	}
	return $resultados;
}
