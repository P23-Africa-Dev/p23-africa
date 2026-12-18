<?php

return [
    'markets' => [
        'Nigeria',
        'Kenya',
        'South Africa',
        'Egypt',
        'Ghana',
        'Morocco',
        'Ethiopia',
        'Tanzania',
        'Rwanda',
        'Ivory Coast',
        'Senegal',
        'Uganda',
        'Multiple / Regional',
        'Undecided',
    ],

    'score_options' => [
        [
            'value' => 0,
            'label' => 'Not started / No',
            'desc' => 'No work done yet, or purely intuition.',
        ],
        [
            'value' => 1,
            'label' => 'Early stage',
            'desc' => 'Initial desk research or informal assumptions only.',
        ],
        [
            'value' => 2,
            'label' => 'In progress',
            'desc' => 'Partially complete, but not yet validated in-market.',
        ],
        [
            'value' => 3,
            'label' => 'Complete',
            'desc' => 'Thoroughly assessed and backed by local evidence.',
        ],
    ],

    'categories' => [
        [
            'id' => 1,
            'title' => 'Market selection',
            'isOptionalNA' => false,
            'questions' => [
                [
                    'id' => 'q1_1',
                    'text' => '1.1 Have you identified the specific African country or countries that best fit your product or service?',
                ],
                [
                    'id' => 'q1_2',
                    'text' => '1.2 Have you assessed the market size, growth potential and commercial attractiveness of your target country?',
                ],
            ],
            'feedback' => [
                'red' => [
                    'headline' => 'High risk of targeting the wrong market',
                    'feedback' => 'You have not yet narrowed your African expansion down to countries backed by hard commercial evidence. Choosing markets based on headline GDP, familiarity, or competitor moves alone is one of the fastest ways to burn budget.',
                    'nextStep' => 'Build a shortlist of 2–3 priority countries and score them on market size, growth rate, ease of doing business, and fit with your offering.',
                ],
                'amber' => [
                    'headline' => 'Promising shortlist, needs deeper validation',
                    'feedback' => 'You have a sense of where you want to go, but key assumptions about market size, commercial attractiveness, or growth potential still need tighter validation before committing resources.',
                    'nextStep' => 'Stress-test your top target country with realistic addressable-market data, sector trends, and entry-barrier checks.',
                ],
                'green' => [
                    'headline' => 'Clear, evidence-backed market focus',
                    'feedback' => 'You have done the homework to pick the right African market(s) and understand their commercial potential. This puts you in a strong position to focus your time and budget where returns are highest.',
                    'nextStep' => 'Convert your market-sizing work into realistic 12-to-36-month revenue targets and phased expansion milestones.',
                ],
            ],
        ],
        [
            'id' => 2,
            'title' => 'Customer demand',
            'isOptionalNA' => false,
            'questions' => [
                [
                    'id' => 'q2_1',
                    'text' => '2.1 Have you validated demand for your offering with potential customers in the target market?',
                ],
                [
                    'id' => 'q2_2',
                    'text' => '2.2 Do you understand local customer needs, buying behaviour and willingness to pay?',
                ],
            ],
            'feedback' => [
                'red' => [
                    'headline' => 'Unvalidated demand is your biggest commercial risk',
                    'feedback' => 'You do not yet have direct evidence that local customers want your offering, or are willing to pay for it at your target price. What sells well in your home market often requires adaptation in Africa.',
                    'nextStep' => 'Speak directly with prospective buyers in-market to test the problem you solve, buying triggers, and realistic price sensitivity.',
                ],
                'amber' => [
                    'headline' => 'Early interest exists: validate willingness to pay',
                    'feedback' => 'You have gathered initial signals of demand, but you still need sharper insight into local buying behaviour, decision-making cycles, and whether interest converts into paid orders.',
                    'nextStep' => 'Run structured customer interviews or a small pilot offer to verify pricing, purchase frequency, and product-fit tweaks.',
                ],
                'green' => [
                    'headline' => 'Validated local demand',
                    'feedback' => 'You understand what local buyers value, how they make purchasing decisions, and what they are willing to pay. That clarity significantly reduces launch risk.',
                    'nextStep' => 'Translate these insights into localised messaging, packaging, service tiers, and sales objection-handling.',
                ],
            ],
        ],
        [
            'id' => 3,
            'title' => 'Competitive position',
            'isOptionalNA' => false,
            'questions' => [
                [
                    'id' => 'q3_1',
                    'text' => '3.1 Have you identified your main local and international competitors?',
                ],
                [
                    'id' => 'q3_2',
                    'text' => '3.2 Have you assessed how your pricing, product and value proposition compare with available alternatives?',
                ],
            ],
            'feedback' => [
                'red' => [
                    'headline' => 'Blind spots on local and alternative competition',
                    'feedback' => 'You have not yet mapped out the full competitive landscape. In many African markets, your real competition includes agile local players, low-cost imports, and informal alternatives, not just familiar international brands.',
                    'nextStep' => 'Audit your top 5–10 direct and indirect competitors, covering pricing, distribution reach, product specs, and after-sales support.',
                ],
                'amber' => [
                    'headline' => 'Competitors identified, differentiation needs sharpening',
                    'feedback' => 'You know who you are up against, but your value proposition and pricing advantage need clearer benchmarking against what local buyers already use and trust.',
                    'nextStep' => 'Define the 2–3 concrete reasons a customer should switch to you, such as total cost of ownership, quality, availability, or local service.',
                ],
                'green' => [
                    'headline' => 'Well-positioned to compete',
                    'feedback' => 'You have a clear view of both local and international rivals and know exactly how your pricing, product, and value proposition stand out.',
                    'nextStep' => 'Build a simple competitor-tracking habit and protect your advantage through strong local service, reliability, and channel execution.',
                ],
            ],
        ],
        [
            'id' => 4,
            'title' => 'Route to market',
            'isOptionalNA' => false,
            'questions' => [
                [
                    'id' => 'q4_1',
                    'text' => '4.1 Have you identified the most suitable route to market, such as distributors, agents, direct sales or local partners?',
                ],
                [
                    'id' => 'q4_2',
                    'text' => '4.2 Do you understand the sales channels and relationships needed to reach your target customers?',
                ],
            ],
            'feedback' => [
                'red' => [
                    'headline' => 'Unclear commercial path to the customer',
                    'feedback' => 'Without a defined route to market and clear understanding of local sales channels, even a strong product will struggle to gain traction.',
                    'nextStep' => 'Compare direct sales, agents, distributors, and local partners against your margins, deal size, and customer-support needs to pick one primary model.',
                ],
                'amber' => [
                    'headline' => 'Model selected, channel execution needs mapping',
                    'feedback' => 'You have identified a likely entry model, but you still need to map the specific relationships, buyer touchpoints, and channel economics required to win consistent sales.',
                    'nextStep' => 'Document your target sales channels, margin structure, typical sales-cycle length, and the key relationships needed to open doors.',
                ],
                'green' => [
                    'headline' => 'Clear, realistic route to market',
                    'feedback' => 'You understand both the right entry model and the sales channels and relationships needed to reach target customers efficiently.',
                    'nextStep' => 'Lock in target account lists, channel KPIs, and realistic ramp-up timelines for your first 6–12 months in-market.',
                ],
            ],
        ],
        [
            'id' => 5,
            'title' => 'Distributor and partner readiness',
            'isOptionalNA' => true,
            'questions' => [
                [
                    'id' => 'q5_1',
                    'text' => '5.1 If using a distributor or local partner, have you identified and independently assessed potential candidates?',
                ],
                [
                    'id' => 'q5_2',
                    'text' => "5.2 Have you assessed potential partners' customer access, financial strength and ability to represent your business?",
                ],
            ],
            'feedback' => [
                'red' => [
                    'headline' => 'High partner-selection risk',
                    'feedback' => 'Rushing into an agreement with the first willing distributor (especially an exclusive one) is one of the most expensive mistakes in African expansion. You need independent vetting before committing.',
                    'nextStep' => 'Build a longlist of potential partners and run structured checks on their market reputation, customer access, and competing brands.',
                ],
                'amber' => [
                    'headline' => 'Candidates shortlisted, deeper due diligence needed',
                    'feedback' => 'You have started identifying potential partners, but you still need to independently verify their financial strength, active customer base, and capacity to represent your brand properly.',
                    'nextStep' => 'Request references, verify financial stability, review existing sales-team capacity, and confirm how they will prioritise your offering.',
                ],
                'green' => [
                    'headline' => 'Strong, independently vetted partner pipeline',
                    'feedback' => 'You have assessed potential partners rigorously across commercial reach, financial health, and brand fit, putting you in a strong negotiating position.',
                    'nextStep' => 'Finalise performance-based agreements with clear sales targets, reporting rhythms, non-exclusivity milestones, and clean exit clauses.',
                ],
                'na' => [
                    'headline' => 'Direct-entry model selected',
                    'feedback' => 'Because you are not relying on distributors or local partners, this category does not apply to your score. Make sure your internal team has the local market access and commercial relationships usually provided by a partner.',
                    'nextStep' => 'Double-check Category 4 (Route to market) and Category 7 (Financial and organisational readiness) to confirm you can sustain a direct operation.',
                ],
            ],
        ],
        [
            'id' => 6,
            'title' => 'Regulatory and operational readiness',
            'isOptionalNA' => false,
            'questions' => [
                [
                    'id' => 'q6_1',
                    'text' => '6.1 Have you investigated the licences, product standards, import requirements and regulations relevant to your offering?',
                ],
                [
                    'id' => 'q6_2',
                    'text' => '6.2 Do you understand the logistics, supply chain, local infrastructure and operational requirements?',
                ],
            ],
            'feedback' => [
                'red' => [
                    'headline' => 'High risk of border delays and compliance surprises',
                    'feedback' => 'Licences, product standards, import rules, and local logistics can delay market entry by months if left too late. Operating assumptions from your home market rarely transfer directly.',
                    'nextStep' => 'Commission a focused regulatory and customs checklist covering permits, product certifications, import duties, and local standards before shipping anything.',
                ],
                'amber' => [
                    'headline' => 'Core rules identified, operational gaps remain',
                    'feedback' => 'You have researched key regulations, but end-to-end execution (freight, customs clearance, warehousing, and local infrastructure) needs further tightening to avoid costly bottlenecks.',
                    'nextStep' => 'Map your full supply chain from origin to end-customer, validate lead times with experienced local logistics providers, and confirm any remaining approvals.',
                ],
                'green' => [
                    'headline' => 'Operationally and regulatorily prepared',
                    'feedback' => 'You understand the licences, standards, import requirements, and logistics realities needed to operate reliably in your target market.',
                    'nextStep' => 'Build realistic buffer time into your launch plan for routine customs, certification renewals, and ongoing compliance monitoring.',
                ],
            ],
        ],
        [
            'id' => 7,
            'title' => 'Financial and organisational readiness',
            'isOptionalNA' => false,
            'questions' => [
                [
                    'id' => 'q7_1',
                    'text' => '7.1 Have you developed a realistic market-entry budget, including working capital and ongoing operating costs?',
                ],
                [
                    'id' => 'q7_2',
                    'text' => '7.2 Do you have the people, management commitment and resources to execute and support the expansion?',
                ],
            ],
            'feedback' => [
                'red' => [
                    'headline' => 'Under-resourced to sustain market entry',
                    'feedback' => 'Expanding into Africa usually takes longer and absorbs more working capital than initial forecasts suggest. Without a ring-fenced budget and clear internal ownership, expansion plans quickly stall.',
                    'nextStep' => 'Build a 12-to-24-month market-entry budget including working capital, travel, legal/compliance, FX exposure, and ongoing operating costs, and assign one accountable internal owner.',
                ],
                'amber' => [
                    'headline' => 'Budget or internal bandwidth is tight',
                    'feedback' => 'You have laid financial or team foundations, but gaps remain in either cash-flow cushioning, realistic operating costs, or protected leadership commitment.',
                    'nextStep' => 'Stress-test your budget against a slower-than-expected revenue ramp and confirm dedicated weekly time from your expansion lead and senior sponsors.',
                ],
                'green' => [
                    'headline' => 'Fully backed to execute',
                    'feedback' => 'You have paired a realistic market-entry budget with committed leadership and internal resources, giving your expansion the staying power needed to build traction.',
                    'nextStep' => 'Tie spending to clear stage-gate milestones and establish a monthly leadership review to track progress against budget and KPIs.',
                ],
            ],
        ],
    ],

    'tiers' => [
        [
            'id' => 'tier1',
            'name' => 'Early Exploration',
            'minPct' => 0,
            'maxPct' => 33,
            'rangeLabel' => '0–14 pts | 0%–33%',
            'gaugeColor' => '#DC2626',
            'summary' => 'You are at the starting line of your African expansion. Right now, there are too many untested assumptions around market fit, customer demand, and regulations to commit meaningful capital. Moving too quickly at this stage is the most common reason companies burn budget in new African markets.',
            'focus' => 'Narrow down 1–2 target countries and validate whether real, paying demand exists before speaking to distributors or investing in setup.',
            'cta' => 'Book a 20-minute Market Selection Scoping Call',
        ],
        [
            'id' => 'tier2',
            'name' => 'Building Momentum',
            'minPct' => 34,
            'maxPct' => 60,
            'rangeLabel' => '15–25 pts | 34%–60%',
            'gaugeColor' => '#D97706',
            'summary' => 'You have laid useful groundwork, but key commercial and operational blind spots remain. You likely have a clear sense of where you want to go, yet still need independent validation around pricing, routes to market, or local compliance before signing agreements.',
            'focus' => 'Close your lowest-scoring categories first (especially any gaps in customer demand, competitive pricing, or regulatory requirements) so you avoid costly rework after launch.',
            'cta' => 'Book a Market Entry Gap Review',
        ],
        [
            'id' => 'tier3',
            'name' => 'Almost Market-Ready',
            'minPct' => 61,
            'maxPct' => 81,
            'rangeLabel' => '26–34 pts | 61%–81%',
            'gaugeColor' => '#2563EB',
            'summary' => 'You have a strong strategic foundation and are well ahead of most businesses looking at Africa. What separates a smooth entry from a stalled launch now is sharper execution: specifically vetting local partners, stress-testing your working capital budget, and clearing final operational hurdles.',
            'focus' => 'Stress-test your weakest 1–2 categories, run independent due diligence on shortlisted partners, and lock in realistic timelines and cash-flow buffers.',
            'cta' => 'Book a Strategy & Partner-Readiness Session',
        ],
        [
            'id' => 'tier4',
            'name' => 'Ready to Execute',
            'minPct' => 82,
            'maxPct' => 100,
            'rangeLabel' => '35–42 pts | 82%–100%',
            'gaugeColor' => '#059669',
            'summary' => 'Your expansion is well-researched, commercially grounded, and backed by solid internal commitment. The main risk at this stage is execution drag: losing momentum on local relationships, supply chain friction, or post-entry channel management.',
            'focus' => 'Move decisively from planning to in-market execution, with clear KPIs, local accountability, and ongoing partner oversight.',
            'cta' => 'Schedule an Executive Execution Consultation',
        ],
    ],
];
