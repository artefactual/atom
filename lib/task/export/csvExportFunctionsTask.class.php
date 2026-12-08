<?php

/*
 * This file is part of the Access to Memory (AtoM) software.
 *
 * Access to Memory (AtoM) is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Access to Memory (AtoM) is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Access to Memory (AtoM).  If not, see <http://www.gnu.org/licenses/>.
 */

/**
 * Export function records to a single CSV file.
 *
 */
class csvExportFunctionsTask extends exportBulkBaseTask
{
    protected $namespace = 'csv';
    protected $name = 'function-export';
    protected $briefDescription = 'Export function record data to a CSV file';

    protected $detailedDescription = <<<'EOF'
Exports all function record data to a CSV file.

For example, this command exports all functions to a CSV file located at /path/to/function.csv:

    [php symfony csv:function-export /path/to/function.csv|INFO]

EOF;

    /**
     * @see sfTask
     *
     * @param mixed $arguments
     * @param mixed $options
     */
    public function execute($arguments = [], $options = [])
    {
        $configuration = ProjectConfiguration::getApplicationConfiguration('qubit', 'cli', false);
        $this->context = sfContext::createInstance($configuration);

        // Prepare CSV exporter
        $writer = new QubitFlatfileExport($arguments['path']);
        $writer->loadResourceSpecificConfiguration('QubitFunctionObject');

        $itemsExported = 0;

        $rows = $this->getFunctionRecords();
        $numItems = count($rows);

        $this->logSection('csv', "Found {$numItems} function records to export. Starting export.");

        foreach ($rows as $row) {
            $functionRecord = QubitFunctionObject::getById($row['id']);
            $this->context->getUser()->setCulture($row['culture']);

            $writer->exportResource($functionRecord);

            $this->indicateProgress($options['items-until-update']);
            ++$itemsExported;
        }

        $this->log('');
        $this->logSection('csv', 'Export complete!');

        return 0;
    }

    /**
     * @see sfTask
     */
    protected function configure()
    {
        $this->addCoreArgumentsAndOptions();
    }

    private function getFunctionRecords()
    {
        $sql = 'SELECT f.id, f.culture '.
            'FROM function_object_i18n f '.
            'INNER JOIN object o ON f.id=o.id '.
            "WHERE o.class_name='QubitFunctionObject';";

        return QubitPdo::fetchAll($sql, null, ['fetchMode' => PDO::FETCH_ASSOC]);
    }
}
