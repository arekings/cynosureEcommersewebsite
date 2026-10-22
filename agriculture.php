<?php
/**
 * Cynosure Ventures - Agriculture division
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/division-template.php';

render_division_page([
    'slug'     => 'agriculture',
    'name'     => 'Agriculture',
    'eyebrow'  => 'Agriculture division',
    'icon'     => 'fa-seedling',
    'tagline'  => 'From the farm gate to the market',
    'summary'  => 'We work with growers, cooperatives and processors to supply inputs, aggregate and grade produce, maintain quality through the chain and open dependable markets for what has been harvested.',
    'tone'     => 'from-emerald-700 to-emerald-500',
    'toneSoft' => 'bg-emerald-50 text-emerald-700',
    'stats'    => [
        ['1,200+', 'Growers in network'],
        ['9', 'Product categories'],
        ['96%', 'Grade compliance'],
        ['4', 'Storage locations'],
    ],
    'services' => [
        ['Farm inputs and crop nutrition', 'fa-seedling', 'Soil testing, seed, fertiliser and crop protection supplied against an agreed seasonal plan.'],
        ['Produce aggregation and grading', 'fa-sort-amount-down', 'Collection points, weighing, grading and packing so buyers receive consistent specification.'],
        ['Cold chain and storage', 'fa-snowflake', 'Temperature-controlled and dry storage that protects quality between harvest and sale.'],
        ['Market linkage', 'fa-store', 'Connection to retailers, institutions, processors and export buyers, backed by structured contracts.'],
        ['Agronomic advisory', 'fa-clipboard-check', 'Extension support on crop husbandry, inputs, post-harvest handling and farm record keeping.'],
        ['Equipment and finance access', 'fa-tractor', 'Facilitated access to machinery, processing equipment and seasonal working capital.'],
    ],
    'process' => [
        ['Plan', 'We map the season, the crop volumes and the buyers before the season opens.'],
        ['Supply', 'Inputs are delivered and technical support is maintained through the growing period.'],
        ['Aggregate', 'Produce is collected, weighed, graded and packed to specification.'],
        ['Sell', 'Consignments are matched to buyers and delivered against agreed terms.'],
    ],
    'highlights' => [
        ['Quality held end to end', 'Grading, handling and storage are specified so quality does not erode between farm and buyer.'],
        ['Grower terms that are clear', 'Collection weights, payment basis and timelines are agreed in writing before the season.'],
        ['Traceable consignments', 'Every lot is recorded against its source, handling history and destination.'],
        ['Broader market reach', 'Aggregation gives smaller growers access to buyers and contracts they could not reach individually.'],
    ],
]);
