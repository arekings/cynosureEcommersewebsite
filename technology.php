<?php
/**
 * Cynosure Ventures - Technology division
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/division-template.php';

render_division_page([
    'slug'     => 'technology',
    'name'     => 'Technology',
    'eyebrow'  => 'Technology division',
    'icon'     => 'fa-microchip',
    'tagline'  => 'Systems that make the operation work',
    'summary'  => 'We design, build and run the software, infrastructure and data systems that businesses depend on, with a bias toward solutions that fit how the organisation actually operates rather than forcing the organisation to fit the tool.',
    'tone'     => 'from-sky-700 to-sky-500',
    'toneSoft' => 'bg-sky-50 text-sky-700',
    'stats'    => [
        ['99.9%', 'Platform uptime'],
        ['40+', 'Systems delivered'],
        ['7', 'Support coverage'],
        ['3', 'Delivery models'],
    ],
    'services' => [
        ['Custom software and platforms', 'fa-code', 'Web applications, portals and internal tools designed around the specific workflow being supported.'],
        ['Mobile and field applications', 'fa-mobile-screen', 'Offline-capable field applications for collection, verification and last-mile execution.'],
        ['Systems integration', 'fa-diagram-project', 'ERP, accounting, payments and logistics platforms joined through clean, documented interfaces.'],
        ['Cloud infrastructure and hosting', 'fa-server', 'Environment provisioning, deployment pipelines, monitoring and managed hosting.'],
        ['Security and access control', 'fa-lock', 'Identity management, role-based access, audit trails and hardening reviews.'],
        ['Data and analytics', 'fa-chart-simple', 'Reporting layers and dashboards that turn operational data into decisions.'],
    ],
    'process' => [
        ['Discover', 'We map the process, the constraints and the people before proposing a system.'],
        ['Design', 'Architecture and scope are agreed, with delivery phased around usable increments.'],
        ['Build', 'Development runs in short cycles with working software reviewed at each stage.'],
        ['Operate', 'We monitor, support and improve the system after it goes live.'],
    ],
    'highlights' => [
        ['Systems that fit the operation', 'Requirements are taken from the people doing the work, not from a template.'],
        ['Documented handover', 'Architecture, access model and runbooks are delivered so the system is maintainable without us.'],
        ['Security treated as baseline', 'Role separation, audit logging and least-privilege access are built in from the start.'],
        ['Support that stays accountable', 'Named engineers carry a support roster and respond against defined targets.'],
    ],
]);
