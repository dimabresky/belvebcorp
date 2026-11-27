<?php

/**
 * UP Department mapping configuration.
 * Key format: 'IndexZP|normalized_name' => elementId
 * Also supports: '_name_normalized' => elementId, '_index_IndexZP' => elementId
 * Group format: '_group_IndexZP|normalized_name' => 'employer'|'boss'
 */

return [
    // Format: 'IndexZP|normalized name' => element_id
    // '1000|руководство банка' => 123,
    // '25000|hr-департамент' => 456,

    // Group assignments
    // '_group_1000|руководство банка' => 'employer',
    // '_group_25000|hr-департамент' => 'employer',
];
