<?php
// Vue PDF de l'historique des participations (librairie FPDF)
// Variable recue du controleur : $participations

// FPDF ne gere pas l'UTF-8 : on convertit le texte (accents) en Windows-1252
$texte = function (string $valeur): string {
    return iconv('UTF-8', 'windows-1252//TRANSLIT', $valeur);
};

// Coupe un texte trop long pour qu'il tienne dans sa colonne
$couper = function (string $valeur, int $max): string {
    return iconv_strlen($valeur, 'UTF-8') > $max ? iconv_substr($valeur, 0, $max - 3, 'UTF-8') . '...' : $valeur;
};

$pdf = new FPDF('P', 'mm', 'A4');
$pdf->SetTitle('Historique des participations');
$pdf->AddPage();

// En-tete du document
$pdf->SetFont('Helvetica', 'B', 16);
$pdf->SetTextColor(25, 135, 84);
$pdf->Cell(0, 10, $texte('Green Tunisia Association'), 0, 1);
$pdf->SetFont('Helvetica', 'B', 13);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 8, $texte('Historique des participations'), 0, 1);
$pdf->SetFont('Helvetica', '', 10);
$pdf->Cell(0, 6, $texte('Exporté le ' . date('d/m/Y à H:i')), 0, 1);
$pdf->Ln(4);

// En-tete du tableau (largeur utile A4 : 190 mm)
$pdf->SetFont('Helvetica', 'B', 10);
$pdf->SetFillColor(25, 135, 84);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(60, 8, $texte('Bénévole'), 1, 0, 'L', true);
$pdf->Cell(95, 8, $texte('Campagne'), 1, 0, 'L', true);
$pdf->Cell(35, 8, $texte("Date d'inscription"), 1, 1, 'C', true);

// Lignes du tableau
$pdf->SetFont('Helvetica', '', 10);
$pdf->SetTextColor(0, 0, 0);
if (!$participations) {
    $pdf->Cell(190, 8, $texte('Aucune participation enregistrée.'), 1, 1, 'C');
}
foreach ($participations as $p) {
    $pdf->Cell(60, 8, $texte($couper($p['nom'] . ' ' . $p['prenom'], 32)), 1);
    $pdf->Cell(95, 8, $texte($couper($p['titre'], 52)), 1);
    $pdf->Cell(35, 8, dateFr($p['date_inscription']), 1, 1, 'C');
}

// Total
$pdf->Ln(4);
$pdf->SetFont('Helvetica', 'B', 10);
$pdf->Cell(0, 6, $texte('Total : ' . count($participations) . ' participation(s)'), 0, 1);

// "D" = telechargement du fichier
$pdf->Output('D', 'historique_participations_' . date('Y-m-d') . '.pdf');
