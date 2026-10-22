<?php
/**
 * Cynosure Ventures - Logistics division
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/division-template.php';

render_division_page([
    'slug'     => 'logistics',
    'name'     => 'Logistics',
    'eyebrow'  => 'Logistics division',
    'icon'     => 'fa-truck-fast',
    'tagline'  => 'Moving goods reliably, end to end',
    'summary'  => 'From origin consolidation to final delivery, we plan, execute and report on the movement of goods across Kenya and the wider East African corridor. One operator, one chain of accountability, live visibility at every handover.',
    'tone'     => 'from-brand-700 to-brand-500',
    'toneSoft' => 'bg-brand-50 text-brand-700',
    'stats'    => [
        ['48', 'Counties served'],
        ['24/7', 'Shipment visibility'],
        ['3', 'Transport modes'],
        ['98%', 'On-time delivery'],
    ],
    'services' => [
        ['Road freight and cross-border haulage', 'fa-road', 'Scheduled and full-load road freight between major depots, with cross-border cover into neighbouring markets.'],
        ['Air and sea freight', 'fa-plane', 'Time-critical air freight and cost-efficient sea consolidation for higher value or larger consignments.'],
        ['Warehousing and distribution', 'fa-warehouse', 'Bonded and general storage, pick and pack, kitting and outbound distribution from our fulfilment centres.'],
        ['Last-mile delivery', 'fa-motorcycle', 'Final delivery to homes, retailers and institutions with proof of delivery captured on handover.'],
        ['Fleet management', 'fa-truck', 'Managed vehicle fleets with preventive maintenance, driver compliance and utilisation reporting.'],
        ['Customs and trade compliance', 'fa-file-shield', 'Documentation preparation, duty handling and clearance support to keep consignments moving.'],
    ],
    'process' => [
        ['Scope', 'We confirm origin, destination, volume, service level and any special handling requirements.'],
        ['Plan', 'Route, mode and carrier are selected against cost, transit time and risk.'],
        ['Move', 'Consignments are loaded, tracked and evidenced at every handover point.'],
        ['Deliver', 'Delivery is confirmed, exceptions are reported and performance is reconciled.'],
    ],
    'highlights' => [
        ['Named account ownership', 'A single contact is accountable for your account across the whole movement, not a queue.'],
        ['Documented exception handling', 'Delays and damage are recorded, escalated on a fixed timeline and closed with a corrective action.'],
        ['Live status visibility', 'Order and consignment status is available on demand, so you answer your customers from fact.'],
        ['Cost transparency', 'Rates are broken down by line item so you can see what drives the cost and where to optimise.'],
    ],
]);
