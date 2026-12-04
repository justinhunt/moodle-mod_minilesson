<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * German strings for minilessonitem_audiochat
 *
 * @package    minilessonitem_audiochat
 * @category   string
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['additem'] = 'Audio-Chat';
$string['aiactions_instructions'] = 'Die KI kann den Chat beenden und Bilder zeigen, wenn deine KI-Anweisungen es ihr sagen. Zum Beispiel: „Wenn der Lernende den Apfel bezahlt hat, zeig apple.png, verabschiede dich und beende den Chat.“';
$string['aiactions_unsupported'] = 'Das in den Admin-Einstellungen gewählte Gemini-Live-Modell (Extended Thinking) unterstützt diese Aktionen noch nicht, daher beendet die KI den Chat nicht und zeigt keine Bilder.';
$string['aiactionsheading'] = 'KI-Aktionen';
$string['aicanend'] = 'KI darf den Chat beenden';
$string['aicanend_desc'] = 'Die KI den Chat beenden lassen, wenn er vorbei ist';
$string['aicanend_help'] = 'Wenn aktiviert, kann die KI den Chat selbst beenden, als hätte der Lernende den Beenden-Button gedrückt. Schreib in die KI-Anweisungen, wann der Chat enden soll. Die KI verabschiedet sich zuerst. Der Lernende kann den Chat jederzeit weiterhin mit dem Beenden-Button beenden.';
$string['aichat_endedbyai'] = 'Die KI hat den Chat beendet.';
$string['aipictures'] = 'Bilder, die die KI zeigen kann';
$string['aipictures_help'] = 'Bilder, die die KI dem Lernenden während des Chats zeigen kann. Die KI kann die Bilder nicht sehen und kennt sie nur am Dateinamen. Gib deshalb jedem Bild einen Namen, der sagt, was es zeigt, etwa redapple.png oder blackkitten.jpg. Schreib in die KI-Anweisungen, wann welches Bild gezeigt werden soll.';
$string['aipictureshown'] = 'Bild: {$a}';
$string['audiochat_silenceduration'] = 'Pause, bevor die KI antwortet';
$string['audiochat_silenceduration_details'] = 'Wie lange die Lernenden mit dem Sprechen aufhören müssen (in Millisekunden), bevor die KI ihren Beitrag als beendet ansieht und antwortet. Erhöhe den Wert, damit die Lernenden mitten im Satz mehr Zeit zum Innehalten und Nachdenken haben. Verringere ihn für ein schnelleres, gesprächsähnlicheres Hin und Her. Standard ist 3500 (3,5 Sekunden). Werte außerhalb des Bereichs 500 bis 30000 fallen auf den Standard zurück. Gilt nur, nachdem die Lernenden gesprochen haben, und nur wenn für das Element „Automatisch senden“ aktiviert ist.';
$string['cantchat_ningxia'] = 'Der Chat ist NICHT verfügbar. Um diesen Elementtyp zu nutzen, muss in den Administratoreinstellungen der MiniLesson-Aktivität ein gültiger {$a}-Schlüssel hinterlegt sein. Der Chat ist außerdem in China (Region Ningxia) nicht verfügbar';
$string['cloudpoodll'] = 'Cloud Poodll';
$string['cloudpoodllaudiochat'] = 'Cloud Poodll (natives Audio)';
$string['cloudpoodllhybridchat'] = 'Cloud Poodll (Hybrid-Audio)';
$string['gemini'] = 'Gemini';
$string['gemini_byok'] = 'Gemini (BYOK)';
$string['geminilivemodel'] = 'Gemini-Live-Modell';
$string['geminilivemodel_details'] = 'Das Gemini-Live-Modell, das verwendet wird, wenn der Anbieter Gemini ist. Gemini 4 Live ist das neueste Modell und der Standard. Gemini 3.8 Live ist das Modell davor. Die 3.1-Vorschau ist das älteste Modell, und du solltest von ihr umsteigen.';
$string['gradingfailed'] = 'Die KI konnte diesen Chat nicht bewerten, daher wurde er mit 0 gewertet. Das Transkript wurde gespeichert.';
$string['item_desc'] = 'Das Element Audio-Chat richtet ein Sprachgespräch mit einem KI-Partner ein. Es kann verwendet werden, um ein Thema zu besprechen oder Fragen zu einem Bild zu stellen. Die Eingaben (Prompts) für den KI-Bot sind Freitext und bearbeitbar.';
$string['openai'] = 'OpenAI';
$string['openai_byok'] = 'OpenAI (BYOK)';
$string['pluginname'] = 'Audio-Chat';
$string['privacy:metadata'] = 'Das Plugin Audio-Chat speichert keine personenbezogenen Daten.';
$string['provider'] = 'Anbieter';
$string['provider_details'] = 'Wähle einen KI-Anbieter für das Element Audio-Chat. Der Cloud-Poodll-Chat funktioniert sofort, allerdings nicht in der Region Ningxia. OpenAI und Gemini benötigen einen API-Schlüssel in den BYOK-Einstellungen der minilesson-Administration.';
$string['textchatfailed'] = 'Die KI hat nicht geantwortet. Bitte versuche es noch einmal.';
$string['unknown'] = 'Unbekannt';
