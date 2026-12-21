<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace mod_minilesson\local\exception;

use mod_minilesson\constants;
use moodle_exception;

/**
 * Cloud Poodll refused a request because the account has used all it may in the current period.
 *
 * Cloud Poodll sets the limits (for example, new audio chat sessions in the last 30 days), so the
 * plugin does not know the numbers. It only tells the user the limit was reached.
 *
 * @package    mod_minilesson
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cloudpoodllquota extends moodle_exception {
    /**
     * Constructor.
     *
     * @param string $debuginfo what was refused, for developers
     */
    public function __construct(string $debuginfo = '') {
        parent::__construct('cloudpoodllquota', constants::M_COMPONENT, '', null, $debuginfo);
    }
}
