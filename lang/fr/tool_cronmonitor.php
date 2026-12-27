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

/**
 *
 * @package    tool_cronmonitor
 * @category   tool
 * @author     Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright  (C) 2008 onwards Valery Fremaux (http://www.mylearningfactory.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL
 */

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

$string['privacy:metadata'] = "Le moniteur de cron ne manipule aucune donnée appartenant aux utilisateurs";

$string['pluginname'] = 'Moniteur de cron';
$string['configpositivemail'] = 'Envoyer les notifications positives';
$string['configpositivemail_desc'] = 'Si activé, le moniteur émet un courriel même en cas de succès de la vérification';
$string['configsavecronfailures'] = 'Sauvegarder les erreurs de cron';
$string['configsavecronfailures_desc'] = 'Si activé, les sorties de cron en erreur sont sauvegardées intégralement dans le répertoire <dataroot>/cronfails. Ceci permet d\'examiner la sortie complète du cron en erreur.';
$string['configcronfailuresmaxfiles'] = 'Nombre max de sauvegardes d\'erreur de cron';
$string['configcronfailuresmaxfiles_desc'] = 'Le nombre maximum de fichiers à sauvegarder. Le fichier le plus ancien sera supprimé. 0 pour ne pas limiter.';
$string['configuserstosendto'] = 'Utilisateurs à notifier';
$string['configuserstosendto_desc'] = '
Donnez une liste séparée par des virgules d\'identifiants utilisateur, ou une entrée complètement qualifiée <username>@<mnethostid>.
Si la liste est vide, tous les administrateurs de site seront notifiés.
';

// Contrôles de santé de la base de données.
$string['confighealthheading'] = 'Contrôles de santé de la base de données';
$string['confighealthheading_desc'] = 'Seuils des contrôles affichés dans Administration du site > Rapports > État du système, et notifiés par le moniteur CLI. Un seuil à 0 désactive le niveau.';
$string['configlockdbwarn'] = 'lock_db : seuil d\'avertissement';
$string['configlockdbwarn_desc'] = 'Nombre de lignes de la table lock_db à partir duquel un avertissement est émis.';
$string['configlockdberror'] = 'lock_db : seuil d\'erreur';
$string['configlockdberror_desc'] = 'Nombre de lignes de la table lock_db à partir duquel une erreur est émise.';
$string['configsessionswarn'] = 'Sessions : seuil d\'avertissement';
$string['configsessionswarn_desc'] = 'Nombre de lignes de la table sessions à partir duquel un avertissement est émis.';
$string['configsessionserror'] = 'Sessions : seuil d\'erreur';
$string['configsessionserror_desc'] = 'Nombre de lignes de la table sessions à partir duquel une erreur est émise.';
$string['configsessionsstalewarn'] = 'Sessions expirées : seuil d\'avertissement';
$string['configsessionsstalewarn_desc'] = 'Nombre de sessions expirées encore présentes dans la table sessions à partir duquel un avertissement est émis. Cela dénote un ramasse-miettes qui ne fonctionne pas.';
$string['configsessionsstaleerror'] = 'Sessions expirées : seuil d\'erreur';
$string['configsessionsstaleerror_desc'] = 'Nombre de sessions expirées encore présentes dans la table sessions à partir duquel une erreur est émise.';

$string['checklockdb'] = 'Taille de la table des verrous (lock_db)';
$string['checklockdb_ok'] = 'La table de verrous {$a->table} contient {$a->count} ligne(s).';
$string['checklockdb_warning'] = 'La table de verrous {$a->table} contient {$a->count} ligne(s), au-delà du seuil d\'avertissement ({$a->warn}).';
$string['checklockdb_error'] = 'La table de verrous {$a->table} contient {$a->count} ligne(s), au-delà du seuil d\'erreur ({$a->error}).';
$string['checklockdb_details'] = 'Avec le gestionnaire de verrous en base, Moodle conserve une ligne par clé de verrou et ne la supprime jamais : à la libération d\'un verrou, seuls son propriétaire et son expiration sont remis à zéro. Le cron prend une clé par tâche ad hoc, donc la table grossit avec le nombre de tâches ad hoc exécutées. Seuils : avertissement à {$a->warn} lignes, erreur à {$a->error} lignes.';
$string['checklockdb_howto'] = 'Une croissance rapide dénote en général un déluge de tâches ad hoc : examinez les tables task_adhoc et task_log. Pour voir quelles clés remplissent la table, regroupez un échantillon des dernières lignes : SELECT SUBSTRING(resourcekey, 1, 30) AS keyprefix, COUNT(*) FROM (SELECT resourcekey FROM {$a->table} ORDER BY id DESC LIMIT 100000) t GROUP BY keyprefix ORDER BY 2 DESC LIMIT 10. Les lignes des verrous libérés (owner IS NULL) peuvent être supprimées, de préférence par lots et hors d\'une exécution du cron. Ne faites un TRUNCATE que si aucun processus Moodle ne tourne.';

$string['checksessions'] = 'Taille de la table des sessions';
$string['checksessions_summary'] = '{$a->count} ligne(s) de session, dont {$a->stale} expirée(s) depuis plus de {$a->grace}.';
$string['checksessions_details'] = 'Table {$a->table}, utilisée quand les sessions sont stockées en base. Gestionnaire de sessions : {$a->handler}. Seuils : taille avertissement à {$a->warn} lignes et erreur à {$a->error} ; sessions expirées avertissement à {$a->stalewarn} et erreur à {$a->staleerror}.';
$string['checksessions_toomany'] = 'La table est plus grosse que prévu. Cherchez un robot d\'indexation créant une session par requête, ou une durée de session trop élevée.';
$string['checksessions_stale'] = 'Les sessions expirées ne sont pas supprimées. Le ramasse-miettes est assuré par la tâche planifiée « Nettoyage des sessions » : vérifiez que le cron tourne et se termine, et que la base n\'est pas bloquée.';
