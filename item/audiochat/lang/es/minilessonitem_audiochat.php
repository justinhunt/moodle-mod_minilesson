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
 * Spanish strings for minilessonitem_audiochat
 *
 * @package    minilessonitem_audiochat
 * @category   string
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['additem'] = 'Chat de voz';
$string['aiactions_instructions'] = 'La IA puede terminar el chat y mostrar imágenes cuando tus instrucciones para la IA se lo indiquen. Por ejemplo: «Cuando el estudiante haya pagado la manzana, muestra apple.png, despídete y termina el chat».';
$string['aiactions_unsupported'] = 'El modelo Gemini Live elegido en los ajustes de administración (Extended Thinking) aún no admite estas acciones, así que la IA no terminará el chat ni mostrará imágenes.';
$string['aiactionsheading'] = 'Acciones de la IA';
$string['aicanend'] = 'La IA puede terminar el chat';
$string['aicanend_desc'] = 'Deja que la IA termine el chat cuando haya acabado';
$string['aicanend_help'] = 'Si está marcado, la IA puede terminar el chat por sí misma, como si el estudiante hubiera pulsado el botón de terminar. Indica en las instrucciones para la IA cuándo debe terminar el chat. La IA se despide primero. El estudiante puede seguir terminando el chat con el botón de terminar en cualquier momento.';
$string['aichat_endedbyai'] = 'La IA terminó el chat.';
$string['aipictures'] = 'Imágenes que puede mostrar la IA';
$string['aipictures_help'] = 'Imágenes que la IA puede mostrar al estudiante durante el chat. La IA no puede ver las imágenes y solo las conoce por su nombre de archivo, así que pon a cada una un nombre que diga lo que muestra, como redapple.png o blackkitten.jpg. Indica en las instrucciones para la IA cuándo mostrar cada imagen.';
$string['aipictureshown'] = 'Imagen: {$a}';
$string['audiochat_silenceduration'] = 'Pausa antes de que responda la IA';
$string['audiochat_silenceduration_details'] = 'Cuánto tiempo debe dejar de hablar el estudiante, en milisegundos, antes de que la IA dé por terminado su turno y responda. Auméntalo para dar a los estudiantes más margen para hacer pausas y pensar a mitad de frase. Redúcelo para un intercambio más rápido y conversacional. El valor predeterminado es 3500 (3,5 segundos). Los valores fuera del rango de 500 a 30000 vuelven al valor predeterminado. Solo se aplica después de que el estudiante haya hablado, y solo cuando el envío automático está activado para el elemento.';
$string['cantchat_ningxia'] = 'El chat NO está disponible. Para usar este tipo de elemento necesitas una clave {$a} válida configurada en los ajustes de administración de la actividad MiniLesson. El chat tampoco está disponible en China (región de Ningxia).';
$string['cloudpoodll'] = 'Cloud Poodll';
$string['cloudpoodllaudiochat'] = 'Cloud Poodll (audio nativo)';
$string['cloudpoodllhybridchat'] = 'Cloud Poodll (audio híbrido)';
$string['gemini'] = 'Gemini';
$string['gemini_byok'] = 'Gemini (BYOK)';
$string['geminilivemodel'] = 'Modelo Gemini Live';
$string['geminilivemodel_details'] = 'El modelo Gemini Live que se usa cuando el proveedor es Gemini. Gemini 4 Live es el modelo más reciente y el predeterminado. Gemini 3.8 Live es el modelo anterior. La versión preliminar 3.1 es la más antigua y deberías dejar de usarla.';
$string['gradingfailed'] = 'La IA no pudo calificar este chat, por lo que obtuvo 0. La transcripción se ha guardado.';
$string['item_desc'] = 'El elemento Chat de voz configura una conversación hablada con un compañero de IA. Puede usarse para debatir un tema o hacer preguntas sobre una imagen. Los enunciados para el bot de IA son texto libre y editable.';
$string['openai'] = 'OpenAI';
$string['openai_byok'] = 'OpenAI (BYOK)';
$string['pluginname'] = 'Chat de voz';
$string['privacy:metadata'] = 'El plugin Chat de voz no almacena ningún dato personal.';
$string['provider'] = 'Proveedor';
$string['provider_details'] = 'Selecciona un proveedor de IA para el elemento Chat de voz. El chat de Cloud Poodll funciona directamente, aunque no en la región de Ningxia. OpenAI y Gemini necesitan una clave de API en los ajustes de administración BYOK de MiniLesson.';
$string['textchatfailed'] = 'La IA no respondió. Inténtalo de nuevo.';
$string['unknown'] = 'Desconocido';
