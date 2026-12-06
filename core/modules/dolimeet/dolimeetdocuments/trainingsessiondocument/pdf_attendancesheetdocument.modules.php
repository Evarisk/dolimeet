<?php
/* Copyright (C) 2025 EVARISK <dev@evarisk.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 * or see https://www.gnu.org/
 */

/**
 *	\file       core/modules/dolimeet/dolimeetdocuments/attendancesheetdocument/pdf_attendance_sheet.modules.php
 *	\ingroup    dolimeet
 *	\brief      File of class to generate attendance sheet document
 */

/**
 *	Class to manage generation of attendance document attendance_sheet
 */

require_once DOL_DOCUMENT_ROOT . '/contrat/class/contrat.class.php';
require_once DOL_DOCUMENT_ROOT . '/projet/class/project.class.php';


class pdf_attendancesheetdocument {
    /**
     * @var DoliDB Database handler
     */
    public $db;

    /**
     * @var string model name
     */
    public $name;

    /**
     * @var string model description (short text)
     */
    public $description;

    /**
     * @var string document type
     */
    public $type;

    /**
     * @var string Error message, read by CommonObject::commonGenerateDocument() when the generation fails
     */
    public $error = '';

    /**
     * @var string[] Error messages
     */
    public $errors = [];

    /**
     * @var string[] Warning messages, read by CommonObject::commonGenerateDocument() after each generation
     */
    public $warnings = [];

    /**
     * @var array Minimum version of PHP required by module.
     * e.g.: PHP ≥ 5.6 = array(5, 6)
     */
    public $phpmin = array(5, 6);

    /**
     * Dolibarr version of the loaded document
     * @var string
     */
    public $version = 'dolibarr';

    /**
     * @var int page_largeur
     */
    public $page_largeur;

    /**
     * @var int page_hauteur
     */
    public $page_hauteur;

    /**
     * @var array format
     */
    public $format;

    /**
     * @var int marge_gauche
     */
    public $marge_gauche = 5;

    /**
     * @var int marge_droite
     */
    public $marge_droite = 5;

    /**
     * @var int marge_haute
     */
    public $marge_haute = 5;

    /**
     * @var int marge_basse
     */
    public $marge_basse = 5;

    /**
     * Page orientation
     * @var string 'P' or 'Portait' (default), 'L' or 'Landscape'
     */
    private $orientation = 'L';

    /**
     * Issuer
     * @var Societe Object that emits
     */
    public $emetteur;

    /**
     * @var string Module
     */
    public string $module = 'dolimeet';

    /**
     * @var string Document type
     */
    public string $document_type = 'pdf_attendancesheetdocument';

    /**
     *	Constructor
     *
     *  @param		DoliDB		$db      Database handler
     */
    public function __construct($db)
    {
        global $langs;

        $this->db           = $db;
        $this->name         = 'attendancesheetdocument';
        $this->description  = $langs->trans("AttendanceSheetDocumentPDFDescription");
        $this->type         = 'pdf_attendancesheetdocument';
        $this->format       = 'A4';
        $this->orientation  = 'P';
        $this->marge_gauche = 5;
        $this->marge_droite = 5;
        $this->marge_haute  = 5;
        $this->marge_basse  = 5;
    }
    /**
     * Sessions signed on the same sheet as this one : the sessions of the same contract held the same day, morning and
     * afternoon side by side. A session without contract stays alone on its sheet
     *
     * @param  Trainingsession $object Session the sheet is generated from
     * @return Trainingsession[]       Sessions of the day, in order of start
     */
    public function getDaySessions($object): array
    {
        if (empty($object->fk_contrat) || empty($object->date_start)) {
            return [$object];
        }

        $day   = dol_print_date($object->date_start, '%Y-%m-%d', 'tzserver');
        $class = get_class($object);
        $tmp   = new $class($this->db);
        $list  = $tmp->fetchAll('ASC', 'date_start', 0, 0, ['customsql' => 't.fk_contrat = ' . ((int) $object->fk_contrat) . ' AND t.model = 0 AND t.status >= 0 AND DATE(t.date_start) = \'' . $this->db->escape($day) . '\'']);
        if (!is_array($list) || empty($list)) {
            return [$object];
        }

        /** @var Trainingsession[] $sessions */
        $sessions = array_values($list);
        usort($sessions, function ($a, $b) {
            return $a->date_start <=> $b->date_start;
        });

        return $sessions;
    }

    /**
     * Column title of a session : Matinée / Après-midi and its hours
     *
     * @param  Trainingsession $session Session
     * @return string
     */
    public function getSessionColumnTitle($session): string
    {
        $hour   = (int) dol_print_date($session->date_start, '%H');
        $period = $hour < 12 ? 'Matinée' : ($hour < 18 ? 'Après-midi' : 'Soirée');

        return $period . ' ' . dol_print_date($session->date_start, '%H:%M') . ' – ' . dol_print_date($session->date_end, '%H:%M');
    }

    /**
     * Table of one role, one row per person, one signature column per session of the day
     *
     * @param  TCPDF  $pdf               PDF
     * @param  string $title             Title of the table
     * @param  array  $sessions          Sessions of the day
     * @param  array  $signaturesBySession Signatories, by session id
     * @param  string $role              Trainee or SessionTrainer
     * @return void
     */
    public function pdfDaySignatureTable($pdf, string $title, array $sessions, array $signaturesBySession, string $role)
    {
        // People of the day, in the order they were added
        $people = [];
        foreach ($sessions as $session) {
            foreach ($signaturesBySession[$session->id] ?? [] as $signature) {
                if ($signature->role !== $role) {
                    continue;
                }
                $key = $signature->element_type . '-' . $signature->element_id;
                if (!isset($people[$key])) {
                    $people[$key] = ['lastname' => $signature->lastname, 'firstname' => $signature->firstname, 'sessions' => []];
                }
                $people[$key]['sessions'][$session->id] = $signature;
            }
        }
        if (empty($people)) {
            return;
        }

        $nbSessions = count($sessions);
        $fixed      = [8, 38, 34];
        $signWidth  = (180 - array_sum($fixed)) / max(1, $nbSessions);
        $rowHeight  = 11;
        $headHeight = 8;

        $printHeader = function () use ($pdf, $fixed, $signWidth, $sessions, $headHeight) {
            $pdf->SetFillColor(0, 150, 135);
            $pdf->SetDrawColor(98, 187, 179);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetFont('helvetica', 'B', 8.5);
            $pdf->Cell($fixed[0], $headHeight, 'N°', 1, 0, 'C', true);
            $pdf->Cell($fixed[1], $headHeight, 'Nom', 1, 0, 'C', true);
            $pdf->Cell($fixed[2], $headHeight, 'Prénom', 1, 0, 'C', true);
            foreach ($sessions as $session) {
                $pdf->Cell($signWidth, $headHeight, $this->getSessionColumnTitle($session), 1, 0, 'C', true);
            }
            $pdf->Ln();
            $pdf->SetTextColor(0, 0, 0);
        };

        $pdf->Ln(3);
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->SetTextColor(0, 150, 135);
        $pdf->Cell(0, 7, $title, 0, 1);
        $printHeader();

        $index = 1;
        foreach ($people as $person) {
            if ($pdf->GetY() + $rowHeight > 256) {
                $pdf->AddPage();
                $pdf->SetY(15);
                $printHeader();
            }
            $y = $pdf->GetY();
            $x = $pdf->GetX();

            $pdf->SetFont('helvetica', '', 9);
            $pdf->SetFillColor(240, 253, 250);
            $pdf->Cell($fixed[0], $rowHeight, (string) ($index++), 1, 0, 'C', true);
            $pdf->Cell($fixed[1], $rowHeight, dol_strtoupper($person['lastname']), 1, 0, 'C');
            $pdf->Cell($fixed[2], $rowHeight, dol_ucfirst($person['firstname']), 1, 0, 'C');

            foreach ($sessions as $session) {
                $cellX     = $pdf->GetX();
                $signature = $person['sessions'][$session->id] ?? null;
                $pdf->Cell($signWidth, $rowHeight, '', 1, 0, 'C');
                $after = $pdf->GetX();

                $status = '';
                if ($signature === null) {
                    $status = 'Non inscrit';
                } elseif ((int) $signature->attendance === 2) {
                    $status = 'Absent';
                } else {
                    if ((int) $signature->attendance === 1) {
                        $status = 'Retard';
                    }
                    if (!empty($signature->signature) && strpos($signature->signature, ',') !== false) {
                        $img = base64_decode(explode(',', $signature->signature)[1]);
                        $pdf->Image('@' . $img, $cellX + 2, $y + 1, $signWidth - 4, $rowHeight - ($status ? 5 : 2), '', '', '', false, 300, '', false, false, 0, 'CM');
                    } elseif ($status === '') {
                        $status = 'Non signé';
                    }
                }
                if ($status !== '') {
                    $pdf->SetFont('helvetica', 'I', 7);
                    $pdf->SetTextColor(150, 60, 60);
                    $pdf->SetXY($cellX, $y + $rowHeight - 4.5);
                    $pdf->Cell($signWidth, 4, $status, 0, 0, 'C');
                    $pdf->SetTextColor(0, 0, 0);
                    $pdf->SetFont('helvetica', '', 9);
                }
                $pdf->SetXY($after, $y);
            }
            $pdf->SetXY($x, $y + $rowHeight);
        }
    }

    function pdfKeyValueGrid($pdf, array $table, $cellHeight, $maxWidth = 190)
    {
        foreach ($table as $row) {

            // 1. Calculs
            $totalLabelWidth = 0;
            $totalSpan = 0;

            foreach ($row as $cell) {
                $totalLabelWidth += $cell['width'];
                $totalSpan += $cell['span'];
            }

            $remainingWidth = $maxWidth - $totalLabelWidth;
            $unitValueWidth = $remainingWidth / max(1, $totalSpan);

            // 2. Rendu
            foreach ($row as $cell) {

                // Label
                $pdf->SetFont('', 'B', 9);
                $pdf->SetFillColor(240, 253, 250);
                $pdf->SetDrawColor(98, 187, 179);
                $pdf->Cell(
                    $cell['width'],
                    $cellHeight,
                    $cell['label'],
                    1,
                    0,
                    'C',
                    true
                );

                // Valeur
                $pdf->SetFont('', '', 9);
                $pdf->SetFillColor(255, 255, 255);
                $pdf->Cell(
                    $unitValueWidth * $cell['span'],
                    $cellHeight,
                    $cell['value'],
                    1,
                    0,
                    'C',
                    true
                );
            }

            $pdf->Ln();
        }
    }

    /**
     * Function to build a document on disk using the generic pdf module.
     *
     * @param  SaturneDocuments $objectDocument  Object source to build document
     * @param  Translate        $outputLangs     Lang object to use for output
     * @param  string           $srcTemplatePath Full path of source filename for generator using a template file
     * @param  int              $hideDetails     Do not show line details
     * @param  int              $hideDesc        Do not show desc
     * @param  int              $hideRef         Do not show ref
     * @param  array            $moreParam       More param (Object/user/etc)
     * @return int                               1 if OK, <=0 if KO
     * @throws Exception
     */
    public function write_file($objectDocument, Translate $outputLangs, string $srcTemplatePath, int $hideDetails = 0, int $hideDesc = 0, int $hideRef = 0, array $moreParam = []): int
    {
        global $action, $conf, $langs, $mysoc, $hookmanager, $user;

        require_once DOL_DOCUMENT_ROOT . '/includes/tecnickcom/tcpdf/tcpdf.php';

        $pdf              = new TCPDF();
        $object           = new Trainingsession($this->db);
        $contract         = new Contrat($this->db);
        $saturneSignature = new SaturneSignature($this->db);
        $thirdParty       = new Societe($this->db);
        $project          = new Project($this->db);

        $object->fetch(!empty($objectDocument->parent_id) ? $objectDocument->parent_id : GETPOSTINT('id'));
        if ($object->id <= 0 && GETPOSTINT('id') > 0) {
            $object->fetch(GETPOSTINT('id'));
        }
        if ($object->fk_contrat > 0) {
            $contract->fetch($object->fk_contrat);
            $contract->fetch_optionals();
        }
        if ($object->fk_soc > 0) {
            $thirdParty->fetch($object->fk_soc);
        }
        if ($object->fk_project > 0) {
            $project->fetch($object->fk_project);
        }

        // One sheet for the whole day : morning and afternoon sessions of the contract, one signature column each
        $sessions            = $this->getDaySessions($object);
        $signaturesBySession = [];
        $totalDuration       = 0;
        foreach ($sessions as $session) {
            $signaturesBySession[$session->id] = $saturneSignature->fetchSignatories($session->id, $object->element);
            if (!is_array($signaturesBySession[$session->id])) {
                $signaturesBySession[$session->id] = [];
            }
            $totalDuration += (int) $session->duration;
        }

        $diroutput = $conf->dolimeet->dir_output ?? '';
        if (empty($diroutput)) {
            $this->error = "Configuration manquante: conf->dolimeet->dir_output";
            return -1;
        }
        $dir = $diroutput . "/attendancesheetdocument/" . $object->ref;
        if (!file_exists($dir)) {
            if (dol_mkdir($dir) < 0) {
                $this->error = "Impossible de créer le répertoire: $dir";
                return -1;
            }
        }
        $dayLabel  = dol_print_date($object->date_start, 'day');
        $file_name = dol_sanitizeFileName(dol_print_date($object->date_start, '%Y%m%d') . '-' . ($contract->ref ?: $object->ref) . '-' . $object->ref . '-feuille-de-presence-journee') . '.pdf';
        $file      = $dir . "/" . $file_name;

        // Formation : the formation service of the contract, else the session label without its day/period suffix
        $formationLabel = '';
        if ($contract->id > 0) {
            require_once __DIR__ . '/../../../../../lib/dolimeet_trainingsession.lib.php';
            $formationLabel = get_formation_label($contract);
        }
        if ($formationLabel === '') {
            $formationLabel = trim(preg_replace('/\s+[–-]\s+J\d+.*$/u', '', $object->label));
        }

        // Location : the location of the training contract
        $location = trim((string) ($contract->array_options['options_trainingsession_location'] ?? ''));

        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();
        $pdf->SetMargins(15, 15, 15);
        $cellHeight = 7;

        /* =========================
           HEADER
        ========================= */

        $pdf->SetXY(15, 12);
        // Scale the company logo into the 50 x 15 mm box left of the title, keeping its aspect ratio (fitbox)
        $logo = $conf->mycompany->dir_output . '/logos/' . getDolGlobalString('MAIN_INFO_SOCIETE_LOGO');
        if (getDolGlobalString('MAIN_INFO_SOCIETE_LOGO') && is_readable($logo)) {
            $pdf->Image($logo, $pdf->GetX(), $pdf->GetY(), 50, 15, '', '', '', false, 300, '', false, false, 0, 'LT');
        }

        // Title on the right
        $pdf->SetXY(115, 12);
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(80, 6, 'FEUILLE DE PRÉSENCE', 0, 2, 'R');
        $pdf->SetFont('helvetica', '', 9);
        $pdf->Cell(80, 5, 'Journée du ' . $dayLabel, 0, 2, 'R');
        if (!empty($project->ref)) {
            $pdf->Cell(80, 5, 'Réf projet : ' . $project->ref, 0, 2, 'R');
        }

        /* =========================
           BLOCS ADRESSES
        ========================= */

        // Company
        $pdf->SetXY(15, 30);
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell(80, 6, 'Émetteur');
        $pdf->Ln(6);
        $pdf->SetFont('helvetica', '', 9);
        $pdf->MultiCell(80, 5,
            $mysoc->name . "\n" .
            $mysoc->address . "\n" .
            $mysoc->zip . " " . $mysoc->town . "\n" .
            "Tél : " . $mysoc->phone . "\n" .
            "Email : " . $mysoc->email . "\n" .
            "Numéro de déclaration (NDA) : " . getDolGlobalString('MAIN_INFO_SOCIETE_TRAINING_ORGANIZATION_NUMBER', 'N/A') . "\n"
        );

        // Third party
        $pdf->Rect(115, 30, 80, 36);
        $pdf->SetXY(118, 32);
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell(70, 6, 'Entreprise');
        $pdf->Ln(6);
        $pdf->SetX(118);
        $pdf->SetFont('helvetica', '', 9);
        $pdf->MultiCell(70, 5,
            $thirdParty->name . "\n" .
            $thirdParty->address . "\n" .
            $thirdParty->zip . " " . $thirdParty->town . "\n" .
            "SIRET : " . $thirdParty->idprof2 . "\n"
        );

        $pdf->SetY(69);

        /* =========================
           BLOC FORMATION
        ========================= */
        $hours = [];
        foreach ($sessions as $session) {
            $hours[] = dol_print_date($session->date_start, '%H:%M') . ' – ' . dol_print_date($session->date_end, '%H:%M');
        }
        $formationData = [
            [
                ['label' => 'Réf Convention', 'value' => $contract->ref ?: '—', 'span' => 1, 'width' => 30],
                ['label' => 'Formation', 'value' => dol_trunc($formationLabel, 52), 'span' => 2, 'width' => 25],
            ],
            [
                ['label' => 'Date', 'value' => $dayLabel, 'span' => 1, 'width' => 30],
                ['label' => 'Horaires', 'value' => implode(' et ', $hours), 'span' => 2, 'width' => 25],
            ],
            [
                ['label' => 'Durée', 'value' => convertSecondToTime($totalDuration, 'allhourmin'), 'span' => 1, 'width' => 30],
                ['label' => 'Sessions', 'value' => implode(', ', array_map(function ($s) { return $s->ref; }, $sessions)), 'span' => 2, 'width' => 25],
            ],
            [
                ['label' => 'Lieu', 'value' => dol_trunc($location !== '' ? $location : 'À renseigner sur la convention', 110), 'span' => 3, 'width' => 30],
            ],
        ];
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->SetTextColor(0, 150, 135);
        $pdf->Cell(0, $cellHeight, 'Formation', 0, 1);
        $pdf->SetTextColor(0, 0, 0);

        $this->pdfKeyValueGrid($pdf, $formationData, $cellHeight, 180);

        $this->pdfDaySignatureTable($pdf, 'Formateur(s)', $sessions, $signaturesBySession, 'SessionTrainer');
        $this->pdfDaySignatureTable($pdf, 'Stagiaires', $sessions, $signaturesBySession, 'Trainee');

        $pdf->Ln(3);
        $pdf->SetFont('helvetica', 'I', 7.5);
        $pdf->SetTextColor(90, 90, 90);
        $pdf->MultiCell(180, 4, 'Chaque stagiaire signe une fois par demi-journée. « Absent », « Retard » et « Non inscrit » sont repris de la présence saisie sur chaque session.', 0, 'L');

        $nbPages = $pdf->getNumPages();
        for ($page = 1; $page <= $nbPages; $page++) {
            $pdf->setPage($page);
        $pdf->SetY(264);
        $pdf->SetFont('helvetica', '', 8);
        $pdf->SetTextColor(128, 128, 128);
        $pdf->MultiCell(190, 3, "La signature des propositions commerciales, commandes, contrats, paiement partiel vaut pour acceptation des CGV ". $mysoc->name, 0, 'C', 0, 1);
        $pdf->SetFont('helvetica', '', 7);
        $pdf->MultiCell(190, 3, "Siège social: " . $mysoc->name . " - " . $mysoc->address . " - " . $mysoc->zip . " " . $mysoc->town . " , " . $mysoc->country, 0, 'C', 0, 1);
        $pdf->MultiCell(190, 3, "Téléphone: " . $mysoc->phone . " - " . $mysoc->url . " - " . $mysoc->email, 0, 'C', 0, 1);
        $pdf->MultiCell(190, 3, getDolGlobalString('SOCIETE_TYPE') . " - Capital de " . $mysoc->capital . " € - SIRET: " . $mysoc->idprof2, 0, 'C', 0, 1);
        $pdf->MultiCell(190, 3, "NAF-APE: " . $mysoc->idprof3 . " - RCS/RM: " . $mysoc->idprof4 . " - Numéro TVA: " . $mysoc->tva_intra, 0, 'C', 0, 1);
        $pdf->SetFont('helvetica', '', 8);
        $pdf->Cell(190, 3, $page . " / " . $nbPages, 0, 1, 'R');
        }
        $pdf->lastPage();

        try {
            $pdf->Output($file, 'F');
        } catch (Exception $exception) {
            $this->error = "Erreur lors de la création du PDF : " . $exception->getMessage();
            return -1;
        }
        if (!file_exists($file)) {
            $this->error = "PDF non généré (fichier introuvable après Output) : $file";
            return -1;
        }

        if (is_object($objectDocument) && method_exists($objectDocument, "setValueFrom")) {
            $res = $objectDocument->setValueFrom("last_main_doc", $file_name, '', null, '', '', $user, '', '');
            if ($res <= 0 && !empty($objectDocument->error)) {
                $this->error = $objectDocument->error;
                return -1;
            }
        }

        if (!empty($conf->global->MAIN_UMASK)) {
            @chmod($file, octdec($conf->global->MAIN_UMASK));
        }
        $this->result = ['fullpath' => $file];
        return 1;
    }
}
