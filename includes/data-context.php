<?php
/**
 * Words that are written the same without diacritics but mean different
 * things ("text without diacritics" mode only). The most frequent form is
 * the default (kuca → kuća); the other form is used when a neighbouring
 * word points to it (pas kuca na vrata → куца, sto dinara → сто).
 *
 * One rule or a list of rules (the first that matches wins).
 * alt     Form to use (lowercase Latin with diacritics).
 * prev    Previous word (lowercase, without diacritics).
 * next    Next word.
 * number  A number right before or after the word.
 * capital Written with a capital letter inside a sentence after one of "prev" (u Nisu → у Нишу).
 *
 * @package NWP_Pismo
 */

defined( 'ABSPATH' ) || exit;

$nwp_pismo_numbers = array( 'dinara', 'din', 'rsd', 'evra', 'eura', 'eur', 'godina', 'godine', 'dana', 'puta', 'posto', 'odsto', 'procenata', 'metara', 'kilometara', 'km', 'kilograma', 'kg', 'grama', 'litara', 'ljudi', 'osoba', 'clanova', 'hiljada', 'miliona', 'komada', 'strana', 'minuta', 'sati', 'sekundi', 'kalorija', 'kcal', 'koraka', 'ponavljanja', 'serija' );

return array(
	// Three words: reći (to say, default), reči (words), reci (tell!).
	'reci'  => array(
		array(
			'alt'    => 'reči',
			'number' => true,
			'prev'   => array( 'ove', 'te', 'tih', 'ovih', 'sve', 'svih', 'nove', 'novih', 'nepoznate', 'nepoznatih', 'strane', 'stranih', 'srpske', 'srpskih', 'engleske', 'engleskih', 'ruzne', 'lepe', 'lepih', 'kljucne', 'kljucnih', 'neke', 'nekih', 'mnoge', 'mnogo', 'vise', 'manje', 'par', 'nekoliko', 'dve', 'tri', 'cetiri', 'broj', 'bez', 'od', 'iz', 'do', 'moje', 'tvoje', 'vase', 'njegove', 'njene', 'lista', 'listu', 'spisak', 'recnik', 'znacenje', 'provera', 'proveru', 'pretraga' ),
			'next'   => array( 'koje', 'kojih', 'kojima', 'su', 'ostaju', 'nisu', 'se', 'iz', 'na', 'sa', 'u', 'i', 'ili' ),
		),
		array(
			'alt'  => 'reci',
			'next' => array( 'mi', 'nam', 'im', 'joj', 'mu', 'meni', 'nama', 'njemu', 'njoj' ),
		),
	),
	'kuca'  => array(
		'alt'  => 'kuca',
		'prev' => array( 'pas', 'srce', 'ko', 'neko', 'sat', 'stalno', 'tiho', 'glasno' ),
		'next' => array( 'na', 'srce', 'srcem', 'jako', 'brzo', 'glasno', 'tiho', 'neko' ),
	),
	'kucaju' => array(
		'alt'  => 'kucaju',
		'prev' => array( 'srca', 'psi', 'neki', 'stalno' ),
		'next' => array( 'na', 'brzo', 'jako', 'glasno' ),
	),
	'sto'   => array(
		'alt'    => 'sto',
		'number' => true,
		'prev'   => array( 'na', 'za', 'od', 'do', 'oko', 'preko', 'pod', 'ispod', 'iznad', 'iza', 'kod', 'pored', 'sa', 'nekih', 'skoro', 'gotovo', 'tacno', 'bar', 'barem', 'najmanje', 'najvise', 'jedan', 'kuhinjski', 'trpezarijski', 'radni', 'okrugli', 'veliki', 'mali', 'drveni' ),
		'next'   => $nwp_pismo_numbers,
	),
	'casa'  => array(
		'alt'  => 'čaša',
		'prev' => array( 'jedna', 'jednu', 'dve', 'pola', 'puna', 'punu', 'prazna', 'praznu', 'velika', 'veliku', 'mala', 'malu', 'jos', 'svaka', 'svaku' ),
		'next' => array( 'vode', 'vina', 'mleka', 'soka', 'piva', 'rakije', 'caja', 'limunade', 'kefira', 'jogurta' ),
	),
	'case'  => array(
		'alt'  => 'čaše',
		'prev' => array( 'dve', 'tri', 'cetiri', 'pet', 'sest', 'osam', 'deset', 'nekoliko' ),
		'next' => array( 'vode', 'vina', 'mleka', 'soka', 'piva', 'rakije', 'caja' ),
	),
	'nisu'  => array(
		'alt'     => 'nišu',
		'capital' => true,
		'prev'    => array( 'u', 'po', 'o', 'prema' ),
	),
	'nis'   => array(
		'alt'     => 'niš',
		'capital' => true,
		'prev'    => array( 'u', 'za', 'kroz', 'na' ),
	),
	'nisa'  => array(
		'alt'     => 'niša',
		'capital' => true,
		'prev'    => array( 'iz', 'do', 'od', 'kod', 'blizu', 'oko', 'pored', 'posle', 'grad' ),
	),
);
