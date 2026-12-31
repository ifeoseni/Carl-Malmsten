<?php

/*
| Every editable field of the public site. The admin "Customize" screen is generated from
| this list, so adding a field here makes it editable and available via SiteSetting::get().
| Types: text, textarea, email, url, links, image, color, checkbox. Default copy follows the launch specification v2.
*/
return [
    'tabs' => [
        'brand' => [
            'label' => 'Header & Brand',
            'fields' => [
                'brand_name' => ['label' => 'Name', 'type' => 'text', 'default' => 'Carl Malmsten'],
                'brand_credentials' => ['label' => 'Designation', 'type' => 'text', 'default' => 'RCC', 'help' => 'Only add credentials once registration status is confirmed.'],
                'brand_tagline' => ['label' => 'Tagline', 'type' => 'text', 'default' => 'Functional & Integrative Psychology'],
                'brand_location' => ['label' => 'Location', 'type' => 'text', 'default' => 'Kelowna, BC'],
                'logo' => ['label' => 'Logo mark', 'type' => 'image', 'default' => '', 'help' => 'Leave empty to use the built-in Ψ mark.'],
                'favicon' => ['label' => 'Favicon', 'type' => 'image', 'default' => 'favicon.svg'],
            ],
        ],
        'booking' => [
            'label' => 'Booking & Contact',
            'fields' => [
                'booking_links' => ['label' => 'Booking links', 'type' => 'links', 'default' => '', 'help' => 'Your booking provider’s https:// address. Every “Book a Session” button opens the website’s booking page, which offers these links. With none here and online booking off, visitors are asked to email or phone.'],
                'booking_label' => ['label' => 'Button label', 'type' => 'text', 'default' => 'Book a Session'],
                'contact_email' => ['label' => 'Contact email', 'type' => 'email', 'default' => 'hello@carlmalmsten.ca', 'help' => 'Shown publicly in the footer and on Fees & Booking. Clear it to hide it.'],
                'contact_phone' => ['label' => 'Contact phone', 'type' => 'text', 'default' => '', 'help' => 'Shown only when filled in.'],
                'contact_address' => ['label' => 'Practice address', 'type' => 'textarea', 'default' => '', 'help' => 'Shown only when filled in.'],
            ],
        ],
        'home' => [
            'label' => 'Home page',
            'fields' => [
                'home_eyebrow' => ['label' => 'Line above heading', 'type' => 'text', 'default' => 'Registered Clinical Counsellor in Kelowna, BC'],
                'hero_title' => ['label' => 'Headline', 'type' => 'textarea', 'default' => "Clarity in yourself.\nStrength in your relationships.", 'help' => 'Each line break starts a new line.'],
                'hero_text' => ['label' => 'Intro text', 'type' => 'textarea', 'default' => 'Professional counselling for individuals, couples and men seeking clarity, connection and meaningful change. In-person counselling in Kelowna and online appointments where appropriate.'],
                'hero_image' => ['label' => 'Portrait', 'type' => 'image', 'default' => 'images/carl-portrait.jpg', 'help' => 'An authentic, approved portrait. Portrait or square, at least 1200px wide. Without one the hero shows text only.'],
                'hero_image_alt' => ['label' => 'Portrait description', 'type' => 'text', 'default' => 'Portrait of Carl Malmsten'],
                'home_approach_title' => ['label' => 'Approach heading', 'type' => 'text', 'default' => 'A functional & integrative approach'],
                'home_functional_title' => ['label' => 'Point 1 title', 'type' => 'text', 'default' => 'Functional'],
                'home_functional_text' => ['label' => 'Point 1 text', 'type' => 'textarea', 'default' => 'Understanding how psychological and relational patterns operate in everyday life.'],
                'home_integrative_title' => ['label' => 'Point 2 title', 'type' => 'text', 'default' => 'Integrative'],
                'home_integrative_text' => ['label' => 'Point 2 text', 'type' => 'textarea', 'default' => 'Drawing on relevant psychological perspectives and therapeutic approaches according to the needs of the individual or couple.'],
                'home_collaborative_title' => ['label' => 'Point 3 title', 'type' => 'text', 'default' => 'Collaborative'],
                'home_collaborative_text' => ['label' => 'Point 3 text', 'type' => 'textarea', 'default' => 'Counselling is collaborative and respects your autonomy, circumstances and goals.'],
                'services_title' => ['label' => 'Services heading', 'type' => 'text', 'default' => 'Find the right support'],
                'about_title' => ['label' => 'About heading', 'type' => 'text', 'default' => 'Meet Carl Malmsten'],
                'about_text' => ['label' => 'About paragraph', 'type' => 'textarea', 'default' => 'I am a Registered Clinical Counsellor (RCC) working with individuals, couples and men. My approach is functional and integrative: we explore the patterns underlying your difficulties, how they operate in everyday life, and what might help you respond differently. The work is collaborative, focused and grounded in your circumstances.'],
                'about_link' => ['label' => 'About link label', 'type' => 'text', 'default' => 'About My Approach'],
                'closing_title' => ['label' => 'Closing heading', 'type' => 'textarea', 'default' => 'Change begins when you can see clearly — and act differently where it matters.'],
                'closing_text' => ['label' => 'Closing text', 'type' => 'textarea', 'default' => 'If you are considering counselling, you can review session options and book an appointment.'],
                'meta_title' => ['label' => 'Search title', 'type' => 'text', 'default' => 'Carl Malmsten, RCC | Counselling in Kelowna, BC'],
                'meta_description' => ['label' => 'Search description', 'type' => 'textarea', 'default' => 'Registered Clinical Counsellor in Kelowna offering individual, couples and men\'s counselling. Explore the approach and book an appointment.'],
            ],
        ],
        'individual' => [
            'label' => 'Individual page',
            'fields' => [
                'individual_h1' => ['label' => 'Page heading', 'type' => 'text', 'default' => 'Individual counselling in Kelowna'],
                'individual_lead' => ['label' => 'Sub-line', 'type' => 'text', 'default' => 'Develop clarity, resilience and direction.'],
                'individual_intro' => ['label' => 'Introduction', 'type' => 'textarea', 'default' => 'Sometimes the difficulties we experience are connected to recurring patterns in how we think, feel, respond and relate to others. Individual counselling offers a space to understand those patterns and explore more constructive ways of living.'],
                'individual_areas' => ['label' => 'Areas we can explore', 'type' => 'textarea', 'default' => "Stress and emotional overwhelm\nRelationship difficulties\nLife transitions\nAvoidance and recurring behavioural patterns\nSelf-understanding and personal direction", 'help' => 'One area per line.'],
                'individual_how' => ['label' => 'How we work', 'type' => 'textarea', 'default' => 'We begin by clarifying what brings you to counselling and what you would like to change. Together we explore the factors maintaining the difficulty and develop practical ways of responding. The pace and focus are tailored to your needs.'],
                'individual_meta_title' => ['label' => 'Search title', 'type' => 'text', 'default' => 'Individual Counselling Kelowna | Carl Malmsten, RCC'],
                'individual_meta_description' => ['label' => 'Search description', 'type' => 'textarea', 'default' => 'Explore stress, recurring patterns, relationships and personal direction through individual counselling in Kelowna.'],
            ],
        ],
        'couples' => [
            'label' => 'Couples page',
            'fields' => [
                'couples_h1' => ['label' => 'Page heading', 'type' => 'text', 'default' => 'Couples counselling in Kelowna'],
                'couples_lead' => ['label' => 'Sub-line', 'type' => 'text', 'default' => 'Understand the patterns. Strengthen the connection.'],
                'couples_intro' => ['label' => 'Introduction', 'type' => 'textarea', 'default' => 'Couples often find themselves repeating the same conflicts, even when both partners want things to improve. CouplesWork focuses on understanding the dynamics beneath these interactions and developing more constructive ways to respond to one another.'],
                'couples_areas' => ['label' => 'Areas we can explore', 'type' => 'textarea', 'default' => "Recurring conflict\nEmotional distance\nCommunication difficulties\nTrust and relationship repair\nIntimacy\nNavigating transitions and differences", 'help' => 'One area per line.'],
                'couples_how' => ['label' => 'How we work', 'type' => 'textarea', 'default' => 'We explore the interaction between partners, including how each responds under tension. The aim is to support awareness, emotional responsiveness, constructive communication and repair, without losing sight of individual boundaries and safety. Couples counselling may not be appropriate in every situation; suitability is assessed collaboratively.'],
                'couples_meta_title' => ['label' => 'Search title', 'type' => 'text', 'default' => 'Couples Counselling Kelowna | CouplesWork'],
                'couples_meta_description' => ['label' => 'Search description', 'type' => 'textarea', 'default' => 'Counselling for couples seeking to understand conflict, strengthen connection and develop healthier ways of relating.'],
            ],
        ],
        'men' => [
            'label' => 'MensWork page',
            'fields' => [
                'men_h1' => ['label' => 'Page heading', 'type' => 'text', 'default' => 'Counselling for men in Kelowna'],
                'men_lead' => ['label' => 'Sub-line', 'type' => 'text', 'default' => 'Responsibility, presence and direction.'],
                'men_intro' => ['label' => 'Introduction', 'type' => 'textarea', 'default' => 'MensWork provides a focused space for men to understand the patterns affecting their emotional lives, relationships and decisions. The work is practical and collaborative, with an emphasis on developing awareness and the capacity to respond intentionally rather than react automatically.'],
                'men_areas' => ['label' => 'Areas we can explore', 'type' => 'textarea', 'default' => "Relationship challenges\nEmotional avoidance\nStress and anger\nProblematic habits and compulsive behaviours\nIdentity, purpose and life transitions", 'help' => 'One area per line.'],
                'men_how' => ['label' => 'How we work', 'type' => 'textarea', 'default' => 'We identify what is happening, what maintains the pattern and what changes are realistic. Where specialist or additional support is needed, we discuss appropriate referral options.'],
                'men_meta_title' => ['label' => 'Search title', 'type' => 'text', 'default' => 'Men\'s Counselling Kelowna | MensWork'],
                'men_meta_description' => ['label' => 'Search description', 'type' => 'textarea', 'default' => 'Counselling for men exploring relationships, emotional patterns, stress and personal direction in Kelowna.'],
            ],
        ],
        'about' => [
            'label' => 'About page',
            'fields' => [
                'about_page_h1' => ['label' => 'Page heading', 'type' => 'text', 'default' => 'About Carl Malmsten'],
                'about_page_lead' => ['label' => 'Designation', 'type' => 'text', 'default' => 'Registered Clinical Counsellor (RCC)'],
                'about_page_intro' => ['label' => 'Introduction', 'type' => 'textarea', 'default' => 'My work is centred on helping people understand the patterns shaping their lives and relationships and develop greater capacity to respond with awareness and intention.'],
                'about_page_approach_title' => ['label' => 'Approach heading', 'type' => 'text', 'default' => 'Functional & Integrative Psychology'],
                'about_page_approach' => ['label' => 'Approach text', 'type' => 'textarea', 'default' => 'Functional refers to understanding how psychological and relational patterns operate in everyday life. Integrative refers to drawing on relevant psychological perspectives and therapeutic approaches according to the needs of the individual or couple. It describes my approach to counselling, not a separate regulated professional designation.'],
                'about_page_process_title' => ['label' => 'Process heading', 'type' => 'text', 'default' => 'The therapeutic process'],
                'about_page_process' => ['label' => 'Process text', 'type' => 'textarea', 'default' => 'We clarify the difficulty, explore the underlying patterns and work toward meaningful, realistic change. Counselling is collaborative and respects your autonomy, circumstances and goals. No particular outcome can be guaranteed.'],
                'about_page_image' => ['label' => 'Photograph', 'type' => 'image', 'default' => 'images/carl-portrait.jpg', 'help' => 'An authentic, approved photograph. Optional.'],
                'about_page_image_alt' => ['label' => 'Photograph description', 'type' => 'text', 'default' => 'Carl Malmsten'],
                'about_page_meta_title' => ['label' => 'Search title', 'type' => 'text', 'default' => 'About Carl Malmsten, RCC | Functional & Integrative Psychology'],
                'about_page_meta_description' => ['label' => 'Search description', 'type' => 'textarea', 'default' => 'Learn about Carl Malmsten\'s collaborative, functional and integrative approach to counselling.'],
            ],
        ],
        'fees' => [
            'label' => 'Fees & Booking',
            'fields' => [
                'fees_h1' => ['label' => 'Page heading', 'type' => 'text', 'default' => 'Fees and appointments'],
                'fees_intro' => ['label' => 'Introduction', 'type' => 'textarea', 'default' => 'Appointments are available in person in Kelowna and online where appropriate.'],
                'fees_intro_booking' => ['label' => 'Introduction: booking sentence', 'type' => 'textarea', 'default' => 'Review available appointment times and session options using the booking link below.', 'help' => 'Shown only once a booking link is set.'],
                'fees_payment_title' => ['label' => 'Payment heading', 'type' => 'text', 'default' => 'Fees and payment'],
                'fees_payment' => ['label' => 'Payment text', 'type' => 'textarea', 'default' => 'Session fees vary by duration and appointment time. Please confirm the applicable fee before booking. Payment options include credit card, e-transfer and cash, as applicable. Receipts are available. Check your insurance provider for coverage of Registered Clinical Counsellor services.'],
                'fees_cancel_title' => ['label' => 'Cancellation heading', 'type' => 'text', 'default' => 'Cancellation policy'],
                'fees_cancel' => ['label' => 'Cancellation text', 'type' => 'textarea', 'default' => 'Please provide at least 24 hours’ notice if you need to cancel or reschedule. Applicable cancellation charges will be communicated before booking.'],
                'fees_book_title' => ['label' => 'Booking heading', 'type' => 'text', 'default' => 'Book an appointment'],
                'fees_emergency' => ['label' => 'Emergency notice', 'type' => 'textarea', 'default' => 'This practice is not an emergency service. In an emergency in Canada, call 911; for suicide crisis support, call or text 988.'],
                'fees_meta_title' => ['label' => 'Search title', 'type' => 'text', 'default' => 'Counselling Fees & Booking | Carl Malmsten, RCC'],
                'fees_meta_description' => ['label' => 'Search description', 'type' => 'textarea', 'default' => 'Find appointment information, payment options and booking for counselling in Kelowna and online.'],
            ],
        ],
        'privacy' => [
            'label' => 'Privacy page',
            'fields' => [
                'privacy_body' => ['label' => 'Privacy policy', 'type' => 'textarea', 'default' => "This policy describes how this website handles information. It does not describe clinical records, which are covered by the information given to you as a client.\n\n## What this website collects\n\nThis website has no contact or intake forms and never takes card details. It uses no advertising pixels, analytics trackers or session recording, and public pages set no cookies.\n\nAs with most websites, the hosting provider may keep standard server logs, such as IP address, time of request and page requested, for security and troubleshooting.\n\n## Booking\n\nAppointments are booked through a separate booking provider. Information you enter there is handled under that provider's privacy policy.\n\n## Email and phone\n\nIf you contact the practice by email or phone, please do not include sensitive health information. Ordinary email is not a secure channel.\n\n## Questions\n\nTo ask about this policy or about your personal information, contact the practice.", 'help' => 'Draft for the owner to review. Formatting: ## for a heading, blank line between paragraphs.'],
                'privacy_meta_title' => ['label' => 'Search title', 'type' => 'text', 'default' => 'Privacy Policy | Carl Malmsten, RCC'],
                'privacy_meta_description' => ['label' => 'Search description', 'type' => 'textarea', 'default' => 'How the Carl Malmsten counselling website handles information.'],
            ],
        ],
        'terms' => [
            'label' => 'Terms page',
            'fields' => [
                'terms_body' => ['label' => 'Terms of use', 'type' => 'textarea', 'default' => "These terms apply to your use of this website. They are not the terms of a counselling relationship, which are explained and agreed with you as a client.\n\n## General information only\n\nThe content of this website is general information. It is not counselling, diagnosis or professional advice for your situation, and using the website does not create a counselling relationship. No particular outcome of counselling can be guaranteed.\n\n## Not an emergency service\n\nThis practice is not an emergency service. In an emergency in Canada, call 911; for suicide crisis support, call or text 988.\n\n## Booking, fees and cancellation\n\nAppointments are subject to availability and suitability. Session fees vary by duration and appointment time; please confirm the applicable fee before booking. Please provide at least 24 hours’ notice if you need to cancel or reschedule. Applicable cancellation charges are communicated before booking.\n\n## Third-party booking\n\nOnline booking, where offered, takes place on a separate provider’s website under that provider’s terms and privacy policy.\n\n## Content and changes\n\nThe text and design of this website may not be republished without permission. These terms may be updated; the version on this page applies.", 'help' => 'Draft for the owner to review. ## for a heading, blank line between paragraphs.'],
                'terms_meta_title' => ['label' => 'Search title', 'type' => 'text', 'default' => 'Terms of Use | Carl Malmsten, RCC'],
                'terms_meta_description' => ['label' => 'Search description', 'type' => 'textarea', 'default' => 'Terms that apply to use of the Carl Malmsten counselling website.'],
            ],
        ],
        'seo' => [
            'label' => 'Search & Verification',
            'fields' => [
                'resources_meta_title' => ['label' => 'Resources page: search title', 'type' => 'text', 'default' => 'Resources | Carl Malmsten, RCC'],
                'resources_meta_description' => ['label' => 'Resources page: search description', 'type' => 'textarea', 'default' => 'Educational reading on relationships, emotional patterns and personal direction from Carl Malmsten, RCC.'],
                'google_site_verification' => ['label' => 'Google Search Console code', 'type' => 'text', 'default' => '', 'help' => 'The content value of the verification meta tag, from the owner’s own Search Console.'],
                'structured_data' => ['label' => 'Publish structured data', 'type' => 'checkbox', 'default' => '0', 'help' => 'Turn on only after name, designation, address and contact details are verified.'],
            ],
        ],
        'design' => [
            'label' => 'Colours',
            'fields' => [
                'color_charcoal' => ['label' => 'Charcoal (header, hero, footer)', 'type' => 'color', 'default' => '#242827'],
                'color_ivory' => ['label' => 'Ivory (page background)', 'type' => 'color', 'default' => '#F5F1E9'],
                'color_ink' => ['label' => 'Ink (body text)', 'type' => 'color', 'default' => '#252927'],
                'color_bronze' => ['label' => 'Bronze (decorative lines)', 'type' => 'color', 'default' => '#A66B36'],
                'color_deep_bronze' => ['label' => 'Deep bronze (buttons, white text)', 'type' => 'color', 'default' => '#805023'],
                'color_forest' => ['label' => 'Forest (booking band)', 'type' => 'color', 'default' => '#29463D'],
            ],
        ],
    ],
];
