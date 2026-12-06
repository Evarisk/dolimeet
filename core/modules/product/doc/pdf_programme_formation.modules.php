<?php
/* Copyright (C) 2026 EVARISK <technique@evarisk.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    core/modules/product/doc/pdf_programme_formation.modules.php
 * \ingroup dolimeet
 * \brief   Training programme (Qualiopi) generated from a formation service (#1071)
 */

require_once DOL_DOCUMENT_ROOT . '/core/modules/product/modules_product.class.php';
require_once DOL_DOCUMENT_ROOT . '/product/class/product.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/company.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/functions2.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/pdf.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/date.lib.php';
dol_include_once('/dolimeet/lib/dolimeet_programme.lib.php');

/**
 * Class pdf_programme_formation
 */
class pdf_programme_formation extends ModelePDFProduct
{
    public $db;
    public $name;
    public $description;
    public $type;
    public $version = 'dolibarr';

    /** @var string Colours */
    private const NAVY_DEFAULT   = '#1e2a3a';
    private const ORANGE_DEFAULT = '#e4572e';

    /** @var string Main and accent colours, from the setup (DOLIMEET_PROGRAMME_COLOR_PRIMARY, _ACCENT) */
    private $navy   = self::NAVY_DEFAULT;
    /** @var string */
    private $orange = self::ORANGE_DEFAULT;

    /** @var int Pages a programme should not go beyond */
    private const MAX_PAGES = 2;
    private const GREY   = '#f4f6f9';
    private const LINE   = '#d6dce4';

    /** @var string Font */
    private $font = 'dejavusans';

    /** @var array Product extrafields (options_ prefix removed) */
    private $fields = [];

    /** @var array Missing Qualiopi fields */
    private $missing = [];

    /** @var float Usable width */
    private $width;

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        global $langs, $mysoc;

        $langs->loadLangs(['main', 'companies', 'products', 'dolimeet@dolimeet']);

        $this->db          = $db;
        $this->name        = 'programme_formation';
        $this->description = $langs->trans('ProgrammeFormationPDF');
        $this->type        = 'pdf';

        $formatarray         = pdf_getFormat();
        $this->page_largeur  = $formatarray['width'];
        $this->page_hauteur  = $formatarray['height'];
        $this->format        = [$this->page_largeur, $this->page_hauteur];
        $this->marge_gauche  = 13;
        $this->marge_droite  = 13;
        $this->marge_haute   = 12;
        $this->marge_basse   = 18;
        $this->width         = $this->page_largeur - $this->marge_gauche - $this->marge_droite;
        $this->option_logo   = 1;
        $this->option_multilang = 0;

        $this->emetteur = $mysoc;
    }

    /**
     * Build the programme of a formation service
     *
     * @param  Product   $object          Formation service
     * @param  Translate $outputlangs     Lang output object
     * @param  string    $srctemplatepath Not used
     * @param  int       $hidedetails     Not used
     * @param  int       $hidedesc        Not used
     * @param  int       $hideref         Not used
     * @return int                        1 if OK, <= 0 if KO
     */
    public function write_file($object, $outputlangs, $srctemplatepath = '', $hidedetails = 0, $hidedesc = 0, $hideref = 0)
    {
        global $user, $langs, $conf, $mysoc, $hookmanager;

        if (!is_object($outputlangs)) {
            $outputlangs = $langs;
        }
        $outputlangs->loadLangs(['main', 'companies', 'products', 'dolimeet@dolimeet']);

        if (empty($conf->product->dir_output)) {
            $this->error = $langs->transnoentities('ErrorConstantNotDefined', 'PRODUCT_OUTPUTDIR');
            return 0;
        }

        $objectref = dol_sanitizeFileName($object->ref);
        $dir       = (!empty($conf->product->multidir_output[$object->entity ?? $conf->entity]) ? $conf->product->multidir_output[$object->entity ?? $conf->entity] : $conf->product->dir_output) . '/' . $objectref;
        $file      = $dir . '/' . $objectref . '_programme.pdf';
        if (!file_exists($dir) && dol_mkdir($dir) < 0) {
            $this->error = $langs->transnoentities('ErrorCanNotCreateDir', $dir);
            return 0;
        }

        $this->navy   = dolimeet_programme_color('DOLIMEET_PROGRAMME_COLOR_PRIMARY', self::NAVY_DEFAULT);
        $this->orange = dolimeet_programme_color('DOLIMEET_PROGRAMME_COLOR_ACCENT', self::ORANGE_DEFAULT);
        $this->fields = dolimeet_programme_load_fields($object);

        $sessions   = dolimeet_programme_template_sessions((int) $object->id);
        $checks     = dolimeet_programme_checks($object, $sessions);
        $this->missing = $checks['missing'];
        $indicators = dolimeet_programme_indicators((int) $object->id);

        if (!is_object($hookmanager)) {
            include_once DOL_DOCUMENT_ROOT . '/core/class/hookmanager.class.php';
            $hookmanager = new HookManager($this->db);
        }
        $hookmanager->initHooks(['pdfgeneration']);
        $parameters = ['file' => $file, 'object' => $object, 'outputlangs' => $outputlangs];
        global $action;
        $hookmanager->executeHooks('beforePDFCreation', $parameters, $object, $action);

        /** @var TCPDF $pdf */
        $pdf = pdf_getInstance($this->format);
        if (class_exists('TCPDF')) {
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);
        }
        $pdf->SetAutoPageBreak(true, $this->marge_basse);
        $pdf->SetMargins($this->marge_gauche, $this->marge_haute, $this->marge_droite);
        $pdf->SetFont($this->font, '', 8.5);
        $pdf->setCellHeightRatio(1.3);
        $pdf->setListIndentWidth(3);
        $pdf->setHtmlVSpace(['ul' => [0 => ['h' => 0, 'n' => 0], 1 => ['h' => 0, 'n' => 0]]]);
        $pdf->Open();
        $pdf->SetTitle($outputlangs->convToOutputCharset($outputlangs->transnoentities('TrainingProgramme') . ' – ' . $object->ref . ' – ' . $object->label));
        $pdf->SetSubject($outputlangs->transnoentities('TrainingProgramme'));
        $pdf->SetCreator('Dolibarr ' . DOL_VERSION);
        $pdf->SetAuthor($outputlangs->convToOutputCharset($mysoc->name));

        $title    = $object->label;
        $subtitle = (string) ($this->fields['prog_subtitle'] ?? '');
        if (preg_match('/^([^(]+)\((.+)\)\s*$/', $object->label, $matches)) {
            $title = trim($matches[1]);
            if ($subtitle === '') {
                $subtitle = trim($matches[2]);
            }
        }

        // Page 1
        $pdf->AddPage();
        $this->pageHeadFirst($pdf, $outputlangs);
        $this->writeHtml($pdf, '<span style="color:' . $this->orange . ';font-size:7pt;font-weight:bold;letter-spacing:1.5px;">PROGRAMME DE FORMATION</span>', 1);
        $this->writeHtml($pdf, '<span style="font-size:20pt;font-weight:bold;color:' . $this->navy . ';">' . $this->esc($title) . '</span>', 0);
        if ($subtitle !== '') {
            $this->writeHtml($pdf, '<span style="font-size:10pt;">' . $this->esc($subtitle) . '</span>', 1);
        }
        $this->pills($pdf, $object);
        $pdf->Ln(3);
        $this->kpi($pdf, $object, $sessions);

        // 1 Objectif
        $this->keep($pdf, function (&$pdf) {
            $this->section($pdf, '1', 'Objectif de la formation');
            $this->writeHtml($pdf, '<table cellpadding="6"><tr><td style="background-color:' . self::GREY . ';border-left:2px solid ' . $this->navy . ';font-size:9pt;">' . $this->field('prog_objective') . '</td></tr></table>');
        });

        // 2 Objectifs opérationnels
        $this->keep($pdf, function (&$pdf) {
            $this->section($pdf, '2', 'Objectifs opérationnels');
            $lines = dolimeet_programme_lines((string) ($this->fields['prog_operational_objectives'] ?? ''));
            if (empty($lines)) {
                $this->writeHtml($pdf, $this->alert('prog_operational_objectives'));
                return;
            }
            $html = '<table cellpadding="2">';
            foreach (array_chunk($lines, 2) as $pair) {
                $html .= '<tr>';
                foreach ([0, 1] as $i) {
                    $html .= '<td width="50%">' . (isset($pair[$i]) ? '<span style="color:' . $this->orange . ';">◎</span> ' . $this->esc($pair[$i]) : '') . '</td>';
                }
                $html .= '</tr>';
            }
            $this->writeHtml($pdf, $html . '</table>');
        });

        // 3 Public, prérequis et positionnement
        $this->keep($pdf, function (&$pdf) {
            $this->section($pdf, '3', 'Public, prérequis et positionnement');
            $this->cards($pdf, [
                ['Public visé', $this->field('prog_target_audience')],
                ['Prérequis', $this->field('prog_prerequisites')],
                ['Positionnement', $this->field('prog_positioning')],
            ]);
        });

        // 4 Déroulé
        $this->keep($pdf, function (&$pdf) use ($sessions, $outputlangs) {
            $this->section($pdf, '4', 'Déroulé');
            $head = 'background-color:' . $this->navy . ';color:#ffffff;font-size:6.8pt;font-weight:bold;';
            $html = '<table cellpadding="4"><tr><td width="20%" style="' . $head . '">SESSION</td><td width="52%" style="' . $head . '">CONTENU</td><td width="16%" style="' . $head . '">HORAIRES</td><td width="12%" style="' . $head . '">DURÉE</td></tr>';
            $total = 0;
            foreach ($sessions as $session) {
                $total += $session['duration'];
                $hours  = $session['date_start'] ? dol_print_date($session['date_start'], '%H:%M', 'tzuserrel') . ' – ' . dol_print_date($session['date_end'], '%H:%M', 'tzuserrel') : '';
                $html  .= '<tr><td style="border-bottom:0.3px solid ' . self::LINE . ';">' . $this->esc($session['label']) . '</td><td style="border-bottom:0.3px solid ' . self::LINE . ';">' . $this->esc(dol_string_nohtmltag($session['content'])) . '</td><td style="border-bottom:0.3px solid ' . self::LINE . ';">' . $hours . '</td><td style="border-bottom:0.3px solid ' . self::LINE . ';">' . $this->hours($session['duration']) . '</td></tr>';
            }
            if (empty($sessions)) {
                $html .= '<tr><td colspan="4">' . $this->alertText($outputlangs->transnoentities('ProgErrorNoTemplateSession')) . '</td></tr>';
            }
            $html .= '<tr><td colspan="3" style="background-color:#eef1f5;font-weight:bold;">Durée totale de la formation</td><td style="background-color:#eef1f5;font-weight:bold;">' . $this->hours($total) . '</td></tr></table>';
            $this->writeHtml($pdf, $html);
        });

        $modules = dolimeet_programme_parse_syllabus((string) ($this->fields['syllabus'] ?? ''));
        // 5 Programme : the title stays with the first row of modules
        $drawPair = function ($pdf, array $pair) {
            $html = '<table cellspacing="4" cellpadding="4"><tr>';
            foreach (array_values($pair) as $j => $module) {
                $index     = array_keys($pair)[$j] + 1;
                $practical = stripos($module['title'], 'pratique') !== false;
                $bg        = $practical ? '#fdeee8' : self::GREY;
                $border    = $practical ? '#f1b9a6' : self::LINE;
                $items     = '';
                foreach ($module['items'] as $item) {
                    $items .= '<li>' . $this->esc($item) . '</li>';
                }
                $html .= '<td width="50%" style="border:0.4px solid ' . $border . ';"><table cellpadding="3"><tr><td style="background-color:' . $bg . ';font-weight:bold;"><span style="color:' . $this->orange . ';">' . $index . '</span>  ' . $this->esc($module['title']) . ($practical ? '  <span style="background-color:' . $this->orange . ';color:#ffffff;font-size:6pt;"> PRATIQUE </span>' : '') . '</td></tr><tr><td>' . ($items ? '<ul>' . $items . '</ul>' : '') . '</td></tr></table></td>';
            }
            if (count($pair) == 1) {
                $html .= '<td width="50%"></td>';
            }
            $this->writeHtml($pdf, $html . '</tr></table>');
        };
        $pairs = array_chunk($modules, 2, true);
        if (empty($pairs)) {
            $this->keep($pdf, function (&$pdf) {
                $this->section($pdf, '5', 'Programme de la formation');
                $this->writeHtml($pdf, $this->alert('syllabus'));
            });
        }
        foreach ($pairs as $k => $pair) {
            $this->keep($pdf, function (&$pdf) use ($pair, $k, $drawPair) {
                if ($k === 0) {
                    $this->section($pdf, '5', 'Programme de la formation');
                }
                $drawPair($pdf, $pair);
            });
        }

        // 6 Modalités
        $this->keep($pdf, function (&$pdf) {
            $this->section($pdf, '6', 'Modalités');
            $evaluation = $this->field('prog_evaluation');
            $threshold  = trim((string) ($this->fields['prog_validation_threshold'] ?? ''));
            if ($threshold !== '') {
                $evaluation .= '<br><b>Acquis validés à partir de ' . ((int) $threshold) . ' %</b>';
            } else {
                $evaluation .= '<br>' . $this->alert('prog_validation_threshold');
            }
            $this->cards($pdf, [
                ['Méthodes et moyens', $this->field('prog_methods')],
                ['Évaluation et validation', $evaluation],
                ['Accessibilité', $this->field('prog_accessibility') . '<br><br><b>Formateur</b><br>' . $this->field('prog_trainer')],
            ]);
        });

        // Indicateurs de résultats (masqués tant qu'il n'y a aucune donnée)
        if ($indicators['trainees'] > 0) {
            $this->keep($pdf, function (&$pdf) use ($indicators) {
                $cell = function ($value, $label) {
                    return '<td width="25%" align="center" style="background-color:' . self::GREY . ';"><span style="font-size:11pt;font-weight:bold;">' . $value . '</span><br><span style="font-size:6.5pt;color:#667788;">' . $label . '</span></td>';
                };
                $html  = '<table cellpadding="5"><tr><td style="border:0.4px solid ' . self::LINE . ';"><b>Indicateurs de résultats</b> <span style="color:#667788;">(année ' . $indicators['year'] . ')</span>';
                $html .= '<table cellspacing="3" cellpadding="3"><tr>';
                $html .= $cell($indicators['satisfaction'] === null ? '— %' : $indicators['satisfaction'] . ' %', 'satisfaction');
                $html .= $cell($indicators['trainees'], 'stagiaires formés');
                $html .= $cell($indicators['attendance'] === null ? '— %' : $indicators['attendance'] . ' %', 'assiduité');
                $html .= $cell($indicators['success'] === null ? '— %' : $indicators['success'] . ' %', 'réussite à l\'évaluation');
                $html .= '</tr></table>';
                $html .= '<span style="font-size:6.8pt;color:#556677;"><b>Méthode de calcul</b> : satisfaction = part des réponses « très satisfait », « satisfait » ou « oui » aux questions à choix des questionnaires stagiaires' . ($indicators['satisfaction_answers'] ? ' (' . $indicators['satisfaction_answers'] . ' réponses)' : '') . ' ; assiduité = heures émargées ÷ heures prévues ; réussite = stagiaires ayant validé les acquis ÷ stagiaires évalués. Période : 1er janvier – 31 décembre ' . $indicators['year'] . '. « — » : donnée non disponible.</span></td></tr></table>';
                $this->writeHtml($pdf, $html);
            });
        }

        // 7 Accès et financement
        $this->keep($pdf, function (&$pdf) {
            $this->section($pdf, '7', 'Accès et financement');
            $funding = $this->field('prog_funding');
            if (trim((string) ($this->fields['prog_rncp_code'] ?? '')) === '') {
                $funding .= '<br>Formation non certifiante : non éligible au CPF.';
            } else {
                $funding .= '<br>Formation certifiante (' . $this->esc($this->fields['prog_rncp_code']) . ') : éligible au CPF.';
            }
            $this->cards($pdf, [
                ['Modalités d\'inscription', $this->field('prog_registration')],
                ['Financements possibles', $funding],
            ]);
        });

        // Contact, référent handicap, réclamations
        $this->keep($pdf, function (&$pdf) use ($mysoc) {
            $name = 'Responsable pédagogique non défini';
            $job = $email = $phone = '';
            $responsibleId = getDolGlobalInt('DOLIMEET_SESSION_TRAINER_RESPONSIBLE');
            if ($responsibleId > 0) {
                $responsible = new User($this->db);
                if ($responsible->fetch($responsibleId) > 0) {
                    $name  = $responsible->getFullName($GLOBALS['langs']);
                    $job   = (string) $responsible->job;
                    $email = (string) $responsible->email;
                    $phone = (string) ($responsible->office_phone ?: $responsible->user_mobile);
                }
            }
            $email     = $email ?: (string) $mysoc->email;
            $phone     = $phone ?: (string) $mysoc->phone;
            $complaint = getDolGlobalString('DOLIMEET_PROGRAMME_COMPLAINT_TEXT', 'Réclamations : par écrit à ' . ($email ?: 'l\'adresse ci-contre') . ', réponse sous 15 jours');
            $html  = '<table cellpadding="6"><tr><td width="68%" style="background-color:' . $this->navy . ';color:#ffffff;"><b>Contact et référent handicap</b><br><span style="font-size:7.5pt;">' . $this->esc($name . ($job ? ' · ' . $job : '')) . '<br>' . $this->esc($complaint) . '</span></td>';
            $html .= '<td width="32%" align="right" style="background-color:' . $this->navy . ';color:#ffffff;font-size:7.5pt;">' . $this->esc($email) . '<br>' . $this->esc($phone) . '</td></tr></table>';
            $pdf->Ln(2);
            $this->writeHtml($pdf, $html);
        });

        // Footers
        $version = (string) ($this->fields['prog_version'] ?? '');
        $version = 'Version ' . ($version !== '' ? $version : '1.0') . ' – ' . dol_print_date($object->date_modification ?: dol_now(), 'day');
        $nbPages = $pdf->getNumPages();
        for ($i = 1; $i <= $nbPages; $i++) {
            $pdf->setPage($i);
            $this->pageFoot($pdf, $object, $version, $i, $nbPages);
        }

        $pdf->Close();
        $pdf->Output($file, 'F');
        dolChmod($file);

        $this->result = ['fullpath' => $file];

        if (!empty($this->missing)) {
            setEventMessages($langs->transnoentities('ProgErrorMissingFields', implode(', ', $this->missing)), [], 'warnings');
        }
        if (!empty($checks['warnings'])) {
            setEventMessages('', $checks['warnings'], 'warnings');
        }
        if ($nbPages > self::MAX_PAGES) {
            setEventMessages($langs->transnoentities('ProgErrorTooManyPages', $nbPages, self::MAX_PAGES), [], 'warnings');
        }

        return 1;
    }

    /**
     * Keep a block on one page : written again on a new page when it crosses the page break
     *
     * @param  TCPDF    $pdf  PDF
     * @param  callable $draw Writer of the block
     * @return void
     */
    private function keep(&$pdf, callable $draw): void
    {
        $pdf->startTransaction();
        $page = $pdf->getPage();
        $draw($pdf);
        if ($pdf->getPage() != $page) {
            $pdf = $pdf->rollbackTransaction();
            $pdf->AddPage();
            $this->pageHeadNext($pdf);
            $draw($pdf);
        } else {
            $pdf->commitTransaction();
        }
    }

    /**
     * Write HTML at the current position
     *
     * @param  TCPDF  $pdf   PDF
     * @param  string $html  HTML
     * @param  float  $after Space after
     * @return void
     */
    private function writeHtml($pdf, string $html, float $after = 0): void
    {
        $pdf->writeHTMLCell($this->width, 0, $this->marge_gauche, $pdf->GetY(), $html, 0, 1, false, true, 'L', true);
        if ($after > 0) {
            $pdf->Ln($after);
        }
    }

    /**
     * Numbered section title
     *
     * @param  TCPDF  $pdf   PDF
     * @param  string $num   Number
     * @param  string $title Title
     * @return void
     */
    private function section($pdf, string $num, string $title): void
    {
        $pdf->Ln(3);
        $y = $pdf->GetY();
        $pdf->SetFillColor(...$this->rgb($this->navy));
        $pdf->Rect($this->marge_gauche, $y, 5, 5, 'F');
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont($this->font, 'B', 8);
        $pdf->SetXY($this->marge_gauche, $y);
        $pdf->Cell(5, 5, $num, 0, 0, 'C');
        $pdf->SetTextColor(...$this->rgb($this->navy));
        $pdf->SetFont($this->font, 'B', 11);
        $pdf->SetXY($this->marge_gauche + 7, $y - 0.3);
        $pdf->Cell(0, 5.5, $title, 0, 0, 'L');
        $titleEnd = $this->marge_gauche + 9 + $pdf->GetStringWidth($title);
        $pdf->SetDrawColor(207, 214, 223);
        $pdf->SetLineWidth(0.2);
        $pdf->Line($titleEnd, $y + 2.7, $this->marge_gauche + $this->width, $y + 2.7);
        $pdf->SetFont($this->font, '', 8.5);
        $pdf->SetTextColor(...$this->rgb($this->navy));
        $pdf->SetY($y + 7);
    }

    /**
     * Cards side by side
     *
     * @param  TCPDF $pdf   PDF
     * @param  array $cards [[title, html]]
     * @return void
     */
    private function cards($pdf, array $cards): void
    {
        $width = round(100 / count($cards), 2);
        $html  = '<table cellspacing="3" cellpadding="5"><tr>';
        foreach ($cards as $card) {
            $html .= '<td width="' . $width . '%" style="border:0.4px solid ' . self::LINE . ';"><b>' . $this->esc($card[0]) . '</b>' . (stripos(ltrim($card[1]), '<ul') === 0 ? '' : '<br>') . $card[1] . '</td>';
        }
        $pdf->SetX($this->marge_gauche - 1);
        $pdf->writeHTMLCell($this->width + 2, 0, $this->marge_gauche - 1, $pdf->GetY(), $html . '</tr></table>', 0, 1, false, true, 'L', true);
    }

    /**
     * Pills under the title
     *
     * @param  TCPDF   $pdf    PDF
     * @param  Product $object Service
     * @return void
     */
    private function pills($pdf, Product $object): void
    {
        $pills = [['Réf. ' . $object->ref, $this->rgb($this->navy), [255, 255, 255]]];
        if (!empty($this->fields['prog_highlight'])) {
            $pills[] = [$this->fields['prog_highlight'], [253, 232, 226], [192, 68, 42]];
        }
        if (!empty($this->fields['prog_action_type'])) {
            $sql    = 'SELECT label FROM ' . MAIN_DB_PREFIX . 'c_trainingsession_type WHERE rowid = ' . ((int) $this->fields['prog_action_type']);
            $resql  = $this->db->query($sql);
            if ($resql && ($obj = $this->db->fetch_object($resql))) {
                $pills[] = [$GLOBALS['langs']->transnoentities($obj->label), [238, 241, 245], [68, 68, 85]];
            }
        }
        if (!empty($this->fields['prog_modality'])) {
            $pills[] = [$this->fields['prog_modality'], [238, 241, 245], [68, 68, 85]];
        }
        $pills[] = [trim((string) ($this->fields['prog_rncp_code'] ?? '')) === '' ? 'Non certifiante' : 'Certifiante ' . $this->fields['prog_rncp_code'], [238, 241, 245], [68, 68, 85]];

        $x = $this->marge_gauche;
        $y = $pdf->GetY() + 1;
        $pdf->SetFont($this->font, 'B', 6.8);
        foreach ($pills as $pill) {
            $w = $pdf->GetStringWidth($pill[0]) + 5;
            $pdf->SetFillColor(...$pill[1]);
            $pdf->RoundedRect($x, $y, $w, 4.6, 2.3, '1111', 'F');
            $pdf->SetTextColor(...$pill[2]);
            $pdf->SetXY($x, $y);
            $pdf->Cell($w, 4.6, $pill[0], 0, 0, 'C');
            $x += $w + 1.5;
        }
        $pdf->SetFont($this->font, '', 8.5);
        $pdf->SetTextColor(...$this->rgb($this->navy));
        $pdf->SetY($y + 6);
    }

    /**
     * Key figures : duration, location, trainees, access delay, price
     *
     * @param  TCPDF   $pdf      PDF
     * @param  Product $object   Service
     * @param  array   $sessions Template sessions
     * @return void
     */
    private function kpi($pdf, Product $object, array $sessions): void
    {
        global $langs;

        $total = array_sum(array_column($sessions, 'duration'));
        $durationDetail = '';
        if (count($sessions) == 1 && $sessions[0]['date_start']) {
            $durationDetail = ($total <= 4 * 3600 ? '½ journée, ' : '') . ((int) dol_print_date($sessions[0]['date_start'], '%H', 'tzuserrel')) . ' h – ' . ((int) dol_print_date($sessions[0]['date_end'], '%H', 'tzuserrel')) . ' h';
        } elseif (count($sessions) > 1) {
            $durationDetail = count($sessions) . ' sessions';
        }

        $min = (int) ($this->fields['prog_min_trainees'] ?? 0);
        $max = (int) ($this->fields['prog_max_trainees'] ?? 0);
        $trainees = $min && $max ? $min . ' à ' . $max : ($max ? 'jusqu\'à ' . $max : ($min ? 'dès ' . $min : ''));
        $traineesDetail = 'stagiaires par session' . ($min ? ' · reportée sous ' . $min : '');

        $price = (float) $object->price;
        $priceValue = $price > 0 ? price($price, 0, $langs, 1, -1, -1, 'auto') . ' HT' : 'Sur devis';

        $cells = [
            ['DURÉE', $this->hours($total), $durationDetail],
            ['LIEU', (string) ($this->fields['prog_location'] ?? ''), (string) ($this->fields['prog_location_detail'] ?? '')],
            ['EFFECTIF', $trainees, $traineesDetail],
            ['DÉLAI D\'ACCÈS', (string) ($this->fields['prog_access_delay'] ?? ''), (string) ($this->fields['prog_access_delay_detail'] ?? '')],
            ['TARIF', $priceValue, (string) ($this->fields['prog_price_detail'] ?? '')],
        ];
        $html = '<table cellpadding="5" style="border:0.4px solid ' . self::LINE . ';"><tr>';
        foreach ($cells as $i => $cell) {
            $value = $cell[1] !== '' ? $this->esc($cell[1]) : '<span style="color:#c0392b;font-size:8pt;">à renseigner</span>';
            $html .= '<td width="20%"' . ($i < 4 ? ' style="border-right:0.3px solid #e3e7ec;"' : '') . '><span style="font-size:6.3pt;color:#7a8494;">' . $cell[0] . '</span><br><span style="font-size:11pt;font-weight:bold;">' . $value . '</span><br><span style="font-size:6.8pt;color:#667788;">' . $this->esc($cell[2]) . '</span></td>';
        }
        $this->writeHtml($pdf, $html . '</tr></table>');
    }

    /**
     * Header of the first page : logo and company
     *
     * @param  TCPDF     $pdf         PDF
     * @param  Translate $outputlangs Lang
     * @return void
     */
    private function pageHeadFirst($pdf, $outputlangs): void
    {
        global $conf, $mysoc;

        $y    = $this->marge_haute;
        $logo = '';
        if (!empty($mysoc->logo)) {
            $logo = $conf->mycompany->dir_output . '/logos/' . $mysoc->logo;
        }
        if ($logo && is_readable($logo)) {
            $pdf->Image($logo, $this->marge_gauche, $y, 0, 15);
        } else {
            $pdf->SetDrawColor(184, 192, 204);
            $pdf->SetLineStyle(['width' => 0.2, 'dash' => '1,1', 'color' => [184, 192, 204]]);
            $pdf->Rect($this->marge_gauche, $y, 48, 15);
            $pdf->SetLineStyle(['width' => 0.2, 'dash' => 0]);
            $pdf->SetTextColor(154, 163, 176);
            $pdf->SetFont($this->font, '', 7);
            $pdf->SetXY($this->marge_gauche, $y);
            $pdf->Cell(48, 15, 'LOGO SOCIÉTÉ', 0, 0, 'C');
        }

        $nda   = getDolGlobalString('MAIN_INFO_SOCIETE_TRAINING_ORGANIZATION_NUMBER');
        $lines = [
            trim($mysoc->address . ' · ' . $mysoc->zip . ' ' . $mysoc->town, ' ·'),
            implode(' · ', array_filter([$mysoc->phone, $mysoc->email, $mysoc->url])),
            implode(' · ', array_filter([$mysoc->idprof2 ? 'SIRET ' . $mysoc->idprof2 : '', $nda ? 'NDA ' . $nda : ''])),
        ];
        $html = (empty($mysoc->name) ? $this->alertText('Société non renseignée : Accueil > Configuration > Société/Organisation') . '<br>' : '') . '<span style="font-size:9.5pt;font-weight:bold;color:' . $this->navy . ';">' . $this->esc($mysoc->name) . '</span><br><span style="font-size:7.3pt;color:#556677;">' . implode('<br>', array_map([$this, 'esc'], array_filter($lines))) . '</span>';
        $pdf->writeHTMLCell(100, 0, $this->marge_gauche + $this->width - 100, $y, $html, 0, 1, false, true, 'R', true);
        $pdf->SetY(max($pdf->GetY(), $y + 16) + 2);
        $pdf->SetDrawColor(...$this->rgb($this->navy));
        $pdf->SetLineWidth(0.6);
        $pdf->Line($this->marge_gauche, $pdf->GetY(), $this->marge_gauche + $this->width, $pdf->GetY());
        $pdf->SetLineWidth(0.2);
        $pdf->SetTextColor(...$this->rgb($this->navy));
        $pdf->SetFont($this->font, '', 8.5);
        $pdf->Ln(4);
    }

    /**
     * Reduced header of the next pages
     *
     * @param  TCPDF $pdf PDF
     * @return void
     */
    private function pageHeadNext($pdf): void
    {
        $pdf->SetY($this->marge_haute);
        $pdf->Ln(2);
    }

    /**
     * Footer
     *
     * @param  TCPDF   $pdf     PDF
     * @param  Product $object  Service
     * @param  string  $version Version text
     * @param  int     $page    Page
     * @param  int     $nbPages Number of pages
     * @return void
     */
    private function pageFoot($pdf, Product $object, string $version, int $page, int $nbPages): void
    {
        global $mysoc;

        $pdf->SetAutoPageBreak(false);
        $y = $this->page_hauteur - 12;
        if ($page > 1) {
            $pdf->SetFont($this->font, 'B', 7.5);
            $pdf->SetTextColor(...$this->rgb($this->navy));
            $pdf->SetXY($this->marge_gauche, 5);
            $pdf->Cell($this->width / 2, 4, trim(preg_replace('/\(.*$/', '', $object->label)) . ' · Réf. ' . $object->ref, 0, 0, 'L');
            $pdf->SetFont($this->font, '', 7);
            $nda = getDolGlobalString('MAIN_INFO_SOCIETE_TRAINING_ORGANIZATION_NUMBER');
            $pdf->Cell($this->width / 2, 4, $mysoc->name . ($nda ? ' · NDA ' . $nda : ''), 0, 0, 'R');
            $pdf->SetDrawColor(207, 214, 223);
            $pdf->Line($this->marge_gauche, 10, $this->marge_gauche + $this->width, 10);
        }
        $pdf->SetDrawColor(207, 214, 223);
        $pdf->Line($this->marge_gauche, $y, $this->marge_gauche + $this->width, $y);
        $pdf->SetTextColor(85, 85, 102);
        $pdf->SetFont($this->font, 'B', 7);
        $pdf->SetXY($this->marge_gauche, $y + 1.5);
        $pdf->Cell($this->width / 3, 4, 'Programme ' . $object->ref, 0, 0, 'L');
        $pdf->SetFont($this->font, '', 7);
        $pdf->Cell($this->width / 3, 4, $version, 0, 0, 'C');
        $pdf->Cell($this->width / 3, 4, 'Page ' . $page . ' / ' . $nbPages, 0, 0, 'R');
        $pdf->SetAutoPageBreak(true, $this->marge_basse);
    }

    /**
     * HTML of a field, or an alert when it is empty
     *
     * @param  string $key Extrafield key
     * @return string
     */
    private function field(string $key): string
    {
        $value = (string) ($this->fields[$key] ?? '');
        if (trim(dol_string_nohtmltag($value)) === '') {
            return $this->alert($key);
        }
        if (dol_textishtml($value)) {
            $value = preg_replace('/<p>\s*<\/p>/i', '', $value);
            $value = preg_replace('/<p[^>]*>(.*?)<\/p>/is', '$1<br>', $value);
            return preg_replace('/(<br\s*\/?>\s*)+$/i', '', $value);
        }
        return nl2br($this->esc($value));
    }

    /**
     * Alert shown instead of an empty Qualiopi field
     *
     * @param  string $key Extrafield key
     * @return string
     */
    private function alert(string $key): string
    {
        global $langs;
        $labels = dolimeet_programme_required_fields();
        return $this->alertText($langs->transnoentities('ProgMissingField', $langs->transnoentities($labels[$key] ?? $key)));
    }

    /**
     * Alert text
     *
     * @param  string $text Text
     * @return string
     */
    private function alertText(string $text): string
    {
        return '<span style="color:#c0392b;font-size:7.5pt;">⚠ ' . $this->esc($text) . '</span>';
    }

    /**
     * Duration in hours
     *
     * @param  int    $seconds Seconds
     * @return string
     */
    private function hours(int $seconds): string
    {
        if ($seconds <= 0) {
            return '';
        }
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        return $h . 'h' . ($m ? sprintf('%02d', $m) : '');
    }

    /**
     * RGB values of a #rrggbb colour
     *
     * @param  string $hex Colour
     * @return int[]
     */
    private function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    /**
     * Escape a text for HTML
     *
     * @param  mixed  $text Text
     * @return string
     */
    private function esc($text): string
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
