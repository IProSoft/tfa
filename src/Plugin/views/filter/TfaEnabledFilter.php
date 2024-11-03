<?php

namespace Drupal\tfa\Plugin\views\filter;

use Drupal\views\Plugin\views\filter\BooleanOperator;
use Drupal\views\Plugin\views\join\Standard;

/**
 * Filter to check if a user has TFA enabled.
 *
 * @ViewsFilter("tfa_enabled_filter")
 */
class TfaEnabledFilter extends BooleanOperator {

    /**
     * {@inheritdoc}
     */
    public function query() {
        $tfa_enabled = $this->value;
        $operator = $this->operator;

        // Define the join configuration.
        $join_config = [
            'left_table' => 'users_field_data',
            'left_field' => 'uid',
            'table' => 'users_data',
            'field' => 'uid',
            'extra' => [
                ['field' => 'module', 'value' => 'tfa', 'operator' => '='],
                ['field' => 'name', 'value' => 'tfa_user_settings', 'operator' => '='],
            ],
        ];

        // Join users_data table.
        $join = new Standard($join_config, 'uid', 'users_field_data');
        $this->query->addRelationship('tfa_ud', $join, 'LEFT');

        $final_operator = $operator === '=' 
        ? ($tfa_enabled ? 'IS NOT NULL' : 'IS NULL') 
        : ($tfa_enabled ? 'IS NULL' : 'IS NOT NULL');

        $this->query->addWhere($this->options['group'], 'tfa_ud.value', NULL, $final_operator);
    }
}
