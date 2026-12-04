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
 * Ukrainian strings for minilessonitem_audiochat
 *
 * @package    minilessonitem_audiochat
 * @category   string
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['additem'] = 'Аудіочат';
$string['aiactions_instructions'] = 'ШІ може завершити чат і показати зображення, коли твої інструкції для ШІ кажуть йому це зробити. Наприклад: «Коли учень заплатить за яблуко, покажи apple.png, попрощайся й заверши чат».';
$string['aiactions_unsupported'] = 'Модель Gemini Live, вибрана в налаштуваннях адміністратора (Extended Thinking), поки що не підтримує ці дії, тому ШІ не завершуватиме чат і не показуватиме зображення.';
$string['aiactionsheading'] = 'Дії ШІ';
$string['aicanend'] = 'ШІ може завершити чат';
$string['aicanend_desc'] = 'Дозволити ШІ завершити чат, коли розмову закінчено';
$string['aicanend_help'] = 'Якщо позначено, ШІ може сам завершити чат, ніби учень натиснув кнопку завершення. Напиши в інструкціях для ШІ, коли чат має закінчитися. ШІ спершу прощається. Учень однаково може будь-коли завершити чат кнопкою завершення.';
$string['aichat_endedbyai'] = 'ШІ завершив чат.';
$string['aipictures'] = 'Зображення, які може показати ШІ';
$string['aipictures_help'] = 'Зображення, які ШІ може показати учневі під час чату. ШІ не бачить зображень і знає їх лише за назвами файлів, тож дай кожному назву, яка описує, що на ньому, наприклад redapple.png або blackkitten.jpg. Напиши в інструкціях для ШІ, коли показувати кожне зображення.';
$string['aipictureshown'] = 'Зображення: {$a}';
$string['audiochat_silenceduration'] = 'Пауза перед відповіддю ШІ';
$string['audiochat_silenceduration_details'] = 'Скільки часу учень має мовчати (у мілісекундах), перш ніж ШІ вважатиме його репліку завершеною та відповість. Збільш, щоб дати учням більше часу на паузу й роздуми посеред речення. Зменш для швидшого, більш розмовного обміну. За замовчуванням 3500 (3,5 секунди). Значення поза діапазоном від 500 до 30000 замінюються значенням за замовчуванням. Діє лише після того, як учень заговорив, і лише коли для елемента ввімкнено «Автоматичне надсилання».';
$string['cantchat_ningxia'] = 'Чат НЕДОСТУПНИЙ. Щоб використовувати цей тип елемента, у налаштуваннях адміністратора активності MiniLesson має бути вказано дійсний ключ {$a}. Чат також недоступний у Китаї (регіон Нінся)';
$string['cloudpoodll'] = 'Cloud Poodll';
$string['cloudpoodllaudiochat'] = 'Cloud Poodll (нативне аудіо)';
$string['cloudpoodllhybridchat'] = 'Cloud Poodll (гібридне аудіо)';
$string['gemini'] = 'Gemini';
$string['gemini_byok'] = 'Gemini (BYOK)';
$string['geminilivemodel'] = 'Модель Gemini Live';
$string['geminilivemodel_details'] = 'Модель Gemini Live, яку використовують, коли провайдер — Gemini. Gemini 4 Live — найновіша модель і значення за замовчуванням. Gemini 3.8 Live — попередня модель. Прев’ю 3.1 — найстаріша модель, і від неї варто відмовитися.';
$string['gradingfailed'] = 'ШІ не зміг оцінити цей чат, тому результат — 0. Транскрипт збережено.';
$string['item_desc'] = 'Елемент «Аудіочат» налаштовує голосову розмову з партнером на основі ШІ. Його можна використовувати для обговорення теми або запитань до зображення. Підказки для бота ШІ — вільний текст, який можна редагувати.';
$string['openai'] = 'OpenAI';
$string['openai_byok'] = 'OpenAI (BYOK)';
$string['pluginname'] = 'Аудіочат';
$string['privacy:metadata'] = 'Плагін «Аудіочат» не зберігає жодних персональних даних.';
$string['provider'] = 'Провайдер';
$string['provider_details'] = 'Обери провайдера ШІ для елемента «Аудіочат». Чат Cloud Poodll працює одразу, але не в регіоні Нінся. Для OpenAI та Gemini потрібен ключ API в адміністративних налаштуваннях BYOK для minilesson.';
$string['textchatfailed'] = 'ШІ не відповів. Спробуй ще раз.';
$string['unknown'] = 'Невідомо';
