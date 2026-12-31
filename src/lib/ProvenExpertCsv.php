<?php
/**
 * Shared parsing helpers for ProvenExpert's CSV review export.
 *
 * Used by both bin/import-provenexpert-reviews.php (turning CSV rows into comments) and
 * bin/verify-provenexpert-imports.php (re-deriving `rating`/`category_ratings` from the
 * `provenexpert_raw_row` meta stored on each imported review, to confirm the import is still
 * reproducible without needing the original CSV file again).
 *
 * @package SRR
 */

namespace SRR;

/**
 * Parses ProvenExpert's CSV export columns.
 */
class ProvenExpertCsv {

	/**
	 * The CSV export's column names, in order, as used as keys of `provenexpert_raw_row`.
	 *
	 * @return string[]
	 */
	public static function get_header() {
		return [
			'Erstellungsdatum',
			'Gesamtbewertung',
			'Bewertungen',
			'Bewerter',
			'Erfahrungsbericht',
			'Empfohlen',
			'Umfrage',
			'Kommentar',
		];
	}

	/**
	 * German -> English translation for ProvenExpert's category/sub-category names (see
	 * srr_translate_category_name() in the import script history for how this was confirmed).
	 *
	 * @param string $name German category or sub-category name, as found in the CSV.
	 *
	 * @return string The English name, or the original name unchanged if it's not a known one.
	 */
	public static function translate_category_name( $name ) {
		static $map = [
			// Top-level categories.
			'Qualität'           => 'Quality',
			'Nutzen'             => 'Value',
			'Leistungen'         => 'Services',
			'Durchführung'       => 'Performance',
			'Methodik'           => 'Methods',
			'Rahmenbedingungen'  => 'External conditions',
			'Aufwand / Nutzen'   => 'Cost/Benefit',

			// Sub-categories under "Qualität"/"Quality".
			'Professionalität'    => 'Professionalism',
			'Lernerfolg'           => 'Learning success',
			'Lösungskompetenz'     => 'Problem solving expertise',
			'Kundenorientierung'   => 'Customer focus',
			'Kreative Impulse'     => 'Creative impulse',
			'Kundenzufriedenheit'  => 'Customer satisfaction',
			'Nachhaltigkeit'       => 'Sustainability',
			'Kundentreue'          => 'Customer loyalty',

			// Sub-categories under "Nutzen"/"Value".
			'Wissensvermittlung'    => 'Knowledge transfer',
			'Themenabdeckung'       => 'Topics covered',
			'Produktivität'         => 'Productivity',
			'Kompetenzaufbau'       => 'Competence development',
			'Praxisbezug'           => 'Practical relevance',
			'Beratung'              => 'Counselling',
			'Lösungswege'           => 'Problem solving',
			'Unterstützung'         => 'Support',
			'Vertrauensverhältnis'  => 'Bond of trust',
			'Zusatzleistungen'      => 'Additional services',

			// Sub-categories under "Leistungen"/"Services".
			'Fachkompetenz'           => 'Expertise',
			'Theorie & Praxis'        => 'Theory & Practice',
			'Ganzheitlichkeit'        => 'Holistic approach',
			'Engagement'              => 'Engagement',
			'Persönliches Auftreten'  => 'Professional demeanour',
			'Einfühlungsvermögen'     => 'Ability to relate',
			'Motivationsvermögen'     => 'Ability to motivate',
			'Gewissenhaftigkeit'      => 'Diligence',
			'Lernerfolgskontrolle'    => 'Monitoring success',
			'Leistungsbewertung'      => 'Performance evaluation',

			// Sub-categories under "Durchführung"/"Performance".
			'Präsentation'          => 'Presentation',
			'Sensibilisierung'      => 'Raising awareness',
			'Überprüfbarkeit'       => 'Verifiability',
			'Kommunikation'         => 'Communication',
			'Veranschaulichung'     => 'Clarification',
			'Zeitmanagement'        => 'Time management',
			'Inhaltlicher Umfang'   => 'Programme scope',
			'Zeitlicher Umfang'     => 'Programme duration',
			'Lerntempo'             => 'Learning pace',
			'Schwierigkeitsgrad'    => 'Level of difficulty',

			// Sub-categories under "Methodik"/"Methods".
			'Strukturiertheit'     => 'Structure',
			'Methoden'             => 'Techniques',
			'Lehrmittel'           => 'Teaching aids',
			'Mobilisierung'        => 'Motivation',
			'Lernatmosphäre'       => 'Learning environment',
			'Moderation'           => 'Moderating',
			'Ergebnisorientierung' => 'Setting goals',
			'Leitungsfähigkeit'    => 'Leadership',
			'Qualitätssicherung'   => 'Quality assurance',
			'Flexibilität'         => 'Flexibility',

			// Sub-categories under "Rahmenbedingungen"/"External conditions".
			'Organisation'        => 'Organisation',
			'Nachbetreuung'       => 'Follow-up',
			'Teilnehmergruppe'    => 'Group dynamics',
			'Veranstaltungsort'   => 'Class location',
			'Räumlichkeiten'      => 'Premises',
			'Ausstattung'         => 'Equipment',
		];

		return $map[ $name ] ?? $name;
	}

	/**
	 * Extract the top-level `["Category","Score",["Sub","Score"]["Sub2","Score2"]...]` groups from a
	 * `Bewertungen` cell, including each category's sub-category breakdown, translating each category
	 * and sub-category name to English on the way.
	 *
	 * @param string $raw Raw `Bewertungen` cell content.
	 *
	 * @return array `[ category => [ 'score' => float, 'sub' => [ subcategory => float ] ] ]`
	 */
	public static function parse_category_ratings( $raw ) {
		$categories = [];
		$length     = strlen( $raw );
		$i          = 0;

		while ( $i < $length ) {
			if ( '[' !== $raw[ $i ] ) {
				$i++;
				continue;
			}

			$depth = 1;
			$j     = $i + 1;

			while ( $j < $length && $depth > 0 ) {
				if ( '[' === $raw[ $j ] ) {
					$depth++;
				} elseif ( ']' === $raw[ $j ] ) {
					$depth--;
				}
				$j++;
			}

			$group = substr( $raw, $i + 1, $j - $i - 2 );

			if ( preg_match( '/^"((?:[^"\\\\]|\\\\.)*)","([0-9.]+)"/', $group, $matches ) ) {
				$remainder   = substr( $group, strlen( $matches[0] ) );
				$sub_ratings = [];

				if ( preg_match_all( '/\["((?:[^"\\\\]|\\\\.)*)","([0-9.]+)"]/', $remainder, $sub_matches, PREG_SET_ORDER ) ) {
					foreach ( $sub_matches as $sub_match ) {
						if ( '' === $sub_match[1] ) {
							continue;
						}

						$sub_ratings[ self::translate_category_name( $sub_match[1] ) ] = (float) $sub_match[2];
					}
				}

				$categories[ self::translate_category_name( $matches[1] ) ] = [
					'score' => (float) $matches[2],
					'sub'   => $sub_ratings,
				];
			}

			$i = $j;
		}

		return $categories;
	}

	/**
	 * Undo the CSV export's `\"` escaping of literal quote marks inside free text.
	 *
	 * @param string $text Raw cell content.
	 *
	 * @return string
	 */
	public static function clean_text( $text ) {
		return str_replace( '\\"', '"', trim( $text ) );
	}
}
