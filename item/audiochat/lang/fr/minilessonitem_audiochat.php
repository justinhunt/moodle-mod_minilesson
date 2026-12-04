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
 * French strings for minilessonitem_audiochat
 *
 * @package    minilessonitem_audiochat
 * @category   string
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['additem'] = 'Chat audio';
$string['aiactions_instructions'] = 'L\'IA peut terminer le chat et montrer des images quand tes instructions pour l\'IA le lui demandent. Par exemple : « Quand l\'apprenant a payé la pomme, montre apple.png, dis au revoir et termine le chat. »';
$string['aiactions_unsupported'] = 'Le modèle Gemini Live choisi dans les réglages d\'administration (Extended Thinking) ne prend pas encore en charge ces actions, donc l\'IA ne terminera pas le chat et ne montrera pas d\'images.';
$string['aiactionsheading'] = 'Actions de l\'IA';
$string['aicanend'] = 'L\'IA peut terminer le chat';
$string['aicanend_desc'] = 'Laisser l\'IA terminer le chat quand il est fini';
$string['aicanend_help'] = 'Si c\'est coché, l\'IA peut terminer le chat elle-même, comme si l\'apprenant avait appuyé sur le bouton de fin. Indique dans les instructions pour l\'IA quand le chat doit se terminer. L\'IA dit d\'abord au revoir. L\'apprenant peut toujours terminer le chat avec le bouton de fin à tout moment.';
$string['aichat_endedbyai'] = 'L\'IA a terminé le chat.';
$string['aipictures'] = 'Images que l\'IA peut montrer';
$string['aipictures_help'] = 'Images que l\'IA peut montrer à l\'apprenant pendant le chat. L\'IA ne voit pas les images et ne les connaît que par leur nom de fichier, alors donne à chacune un nom qui dit ce qu\'elle montre, comme redapple.png ou blackkitten.jpg. Indique dans les instructions pour l\'IA quand montrer chaque image.';
$string['aipictureshown'] = 'Image : {$a}';
$string['audiochat_silenceduration'] = 'Pause avant la réponse de l\'IA';
$string['audiochat_silenceduration_details'] = 'Durée pendant laquelle l\'apprenant doit cesser de parler, en millisecondes, avant que l\'IA considère son tour comme terminé et réponde. Augmente-la pour laisser plus de temps aux apprenants de marquer une pause et de réfléchir au milieu d\'une phrase. Diminue-la pour des échanges plus rapides et plus conversationnels. La valeur par défaut est 3500 (3,5 secondes). Les valeurs en dehors de la plage 500 à 30000 reviennent à la valeur par défaut. Cela ne s\'applique qu\'après que l\'apprenant a parlé, et uniquement lorsque l\'option Envoi automatique est activée pour l\'élément.';
$string['cantchat_ningxia'] = 'Le chat n\'est PAS disponible. Pour utiliser ce type d\'élément, une clé {$a} valide doit être définie dans les paramètres d\'administration de l\'activité MiniLesson. Le chat n\'est pas non plus disponible en Chine (région de Ningxia)';
$string['cloudpoodll'] = 'Cloud Poodll';
$string['cloudpoodllaudiochat'] = 'Cloud Poodll (audio natif)';
$string['cloudpoodllhybridchat'] = 'Cloud Poodll (audio hybride)';
$string['gemini'] = 'Gemini';
$string['gemini_byok'] = 'Gemini (BYOK)';
$string['geminilivemodel'] = 'Modèle Gemini Live';
$string['geminilivemodel_details'] = 'Le modèle Gemini Live utilisé lorsque le fournisseur est Gemini. Gemini 4 Live est le modèle le plus récent et la valeur par défaut. Gemini 3.8 Live est le modèle précédent. La préversion 3.1 est la plus ancienne et tu devrais l\'abandonner.';
$string['gradingfailed'] = 'L\'IA n\'a pas pu noter ce chat, il obtient donc 0. La transcription a été enregistrée.';
$string['item_desc'] = 'L\'élément Chat audio met en place une conversation orale avec un partenaire IA. Il peut servir à discuter d\'un sujet ou à poser des questions sur une image. Les consignes données au robot IA sont du texte libre et modifiable.';
$string['openai'] = 'OpenAI';
$string['openai_byok'] = 'OpenAI (BYOK)';
$string['pluginname'] = 'Chat audio';
$string['privacy:metadata'] = 'Le plugin Chat audio ne stocke aucune donnée personnelle.';
$string['provider'] = 'Fournisseur';
$string['provider_details'] = 'Sélectionne un fournisseur d\'IA pour l\'élément Chat audio. Le chat Cloud Poodll fonctionne immédiatement, mais pas dans la région de Ningxia. OpenAI et Gemini ont besoin d\'une clé API dans les paramètres d\'administration BYOK de minilesson.';
$string['textchatfailed'] = 'L\'IA n\'a pas répondu. Réessaie.';
$string['unknown'] = 'Inconnu';
