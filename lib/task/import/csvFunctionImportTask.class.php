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
 * Import csv function data.
 *
 */
class csvFunctionImportTask extends csvImportBaseTask
{
    protected $namespace = 'csv';
    protected $name = 'function-import';
    protected $briefDescription = 'Import CSV function data';
    protected $detailedDescription = <<<'EOF'
Import CSV function data
EOF;

    /**
     * @see sfTask
     *
     * @param mixed $arguments
     * @param mixed $options
     */
    public function execute($arguments = [], $options = [])
    {
        $this->validateOptions($options);

        $skipRows = ($options['skip-rows']) ? $options['skip-rows'] : 0;

        if (false === $fh = fopen($arguments['filename'], 'rb')) {
            throw new sfException('You must specify a valid filename');
        }

        $databaseManager = new sfDatabaseManager($this->configuration);
        $conn = $databaseManager->getDatabase('propel')->getConnection();

        $termData = QubitFlatfileImport::loadTermsFromTaxonomies([
            QubitTaxonomy::DESCRIPTION_DETAIL_LEVEL_ID => 'detailLevelTypes',
            QubitTaxonomy::DESCRIPTION_STATUS_ID => 'descriptionStatusTypes',
            QubitTaxonomy::FUNCTION_ID => 'typeId',
        ]);

        // Define import
        $import = new QubitFlatfileImport([
            // Pass context
            'context' => sfContext::createInstance($this->configuration),

            // What type of object are we importing?
            'className' => 'QubitFunctionObject',

            // Allow silencing of progress info
            'displayProgress' => ($options['quiet']) ? false : true,

            // How many rows should import until we display an import status update?
            'rowsUntilProgressDisplay' => $options['rows-until-update'],

            // Where to log errors to
            'errorLog' => $options['error-log'],

            // The status array is a place to put data that should be accessible
            // from closure logic using the getStatus method
            'status' => [
                'options' => $options,
                'descriptionStatusTypes' => $termData['descriptionStatusTypes'],
                'detailLevelTypes' => $termData['detailLevelTypes'],
                'typeId' => $termData['typeId'],
            ],

            'standardColumns' => [
                'authorizedFormOfName',
                'classification',
                'dates',
                'description',
                'history',
                'legislation',
                'revisionHistory',
                'rules',
                'sources',
                'culture',
            ],

            // These values get stored to the rowStatusVars array
            'variableColumns' => [
                'institutionIdentifier',
            ],

            // Import logic to execute before saving information object
            'preSaveLogic' => function (&$self) {
              // set typeId, descriptionStatusId, descriptionDetailId
            },
        ]);

        $import->csv($fh, $skipRows);
    }

    /**
     * @see sfTask
     */
    protected function configure()
    {
        parent::configure();
        $this->addOptions([
            new sfCommandOption(
                'ignore-duplicates',
                null,
                sfCommandOption::PARAMETER_NONE,
                'Load all records from csv, including duplicates.'
            ),
        ]);
    }
}
