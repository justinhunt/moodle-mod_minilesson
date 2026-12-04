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
 * Norwegian strings for minilessonitem_audiochat
 *
 * @package    minilessonitem_audiochat
 * @category   string
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['additem'] = 'Lydsamtale';
$string['aiactions_instructions'] = 'AI-en kan avslutte samtalen og vise bilder når AI-instruksjonene dine ber den om det. For eksempel: «Når eleven har betalt for eplet, vis apple.png, si ha det og avslutt samtalen.»';
$string['aiactions_unsupported'] = 'Gemini Live-modellen som er valgt i administratorinnstillingene (Extended Thinking), støtter ikke disse handlingene ennå, så AI-en vil ikke avslutte samtalen eller vise bilder.';
$string['aiactionsheading'] = 'AI-handlinger';
$string['aicanend'] = 'AI-en kan avslutte samtalen';
$string['aicanend_desc'] = 'La AI-en avslutte samtalen når den er over';
$string['aicanend_help'] = 'Hvis dette er krysset av, kan AI-en avslutte samtalen selv, som om eleven hadde trykket på avslutt-knappen. Skriv i AI-instruksjonene når samtalen skal avsluttes. AI-en sier ha det først. Eleven kan fortsatt avslutte samtalen med avslutt-knappen når som helst.';
$string['aichat_endedbyai'] = 'AI-en avsluttet samtalen.';
$string['aipictures'] = 'Bilder AI-en kan vise';
$string['aipictures_help'] = 'Bilder AI-en kan vise eleven under samtalen. AI-en kan ikke se bildene og kjenner dem bare ved filnavnet, så gi hvert bilde et navn som sier hva det viser, som redapple.png eller blackkitten.jpg. Skriv i AI-instruksjonene når hvert bilde skal vises.';
$string['aipictureshown'] = 'Bilde: {$a}';
$string['audiochat_silenceduration'] = 'Pause før AI-en svarer';
$string['audiochat_silenceduration_details'] = 'Hvor lenge eleven må slutte å snakke, i millisekunder, før AI-en regner turen som ferdig og svarer. Øk verdien for å gi elevene mer rom til å ta pauser og tenke midt i en setning. Senk den for en raskere, mer samtalepreget veksling. Standard er 3500 (3,5 sekunder). Verdier utenfor området 500 til 30000 går tilbake til standard. Gjelder bare etter at eleven har snakket, og bare når Send automatisk er på for elementet.';
$string['cantchat_ningxia'] = 'Prat er IKKE tilgjengelig. For å bruke denne elementtypen må du ha en gyldig {$a}-nøkkel angitt i MiniLesson-aktivitetens administrasjonsinnstillinger. Prat er heller ikke tilgjengelig i Kina (Ningxia-regionen).';
$string['cloudpoodll'] = 'Cloud Poodll';
$string['cloudpoodllaudiochat'] = 'Cloud Poodll (nativ lyd)';
$string['cloudpoodllhybridchat'] = 'Cloud Poodll (hybridlyd)';
$string['gemini'] = 'Gemini';
$string['gemini_byok'] = 'Gemini (BYOK)';
$string['geminilivemodel'] = 'Gemini Live-modell';
$string['geminilivemodel_details'] = 'Gemini Live-modellen som brukes når leverandøren er Gemini. Gemini 4 Live er den nyeste modellen og standarden. Gemini 3.8 Live er modellen før den. 3.1-forhåndsvisningen er den eldste, og du bør gå bort fra den.';
$string['gradingfailed'] = 'AI-en kunne ikke vurdere denne samtalen, så den fikk 0. Transkripsjonen er lagret.';
$string['item_desc'] = 'Lydsamtale-elementet setter opp en muntlig samtale med en AI-partner. Det kan brukes til å diskutere et emne eller stille spørsmål om et bilde. Ledetekstene til AI-boten er fri tekst og kan redigeres.';
$string['openai'] = 'OpenAI';
$string['openai_byok'] = 'OpenAI (BYOK)';
$string['pluginname'] = 'Lydsamtale';
$string['privacy:metadata'] = 'Lydsamtale-programtillegget lagrer ingen personopplysninger.';
$string['provider'] = 'Leverandør';
$string['provider_details'] = 'Velg en AI-leverandør for Lydsamtale-elementet. Cloud Poodll-samtale fungerer rett ut av boksen, men ikke i Ningxia-regionen. OpenAI og Gemini trenger en API-nøkkel i MiniLessons BYOK-administrasjonsinnstillinger.';
$string['textchatfailed'] = 'AI-en svarte ikke. Prøv igjen.';
$string['unknown'] = 'Ukjent';
