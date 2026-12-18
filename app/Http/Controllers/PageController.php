<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function about(): Response
    {
        return Inertia::render('public/page', [
            'title' => 'About Worldframe',
            'body' => 'Worldframe is an English-language world news site for readers in Tier-1 markets. We publish clear reporting across politics, business, technology, climate, culture and opinion — with the story framed first, and the noise cut.',
        ]);
    }

    public function contact(): Response
    {
        return Inertia::render('public/page', [
            'title' => 'Contact',
            'body' => 'Newsroom tips and corrections: newsroom@worldframe.news. Advertising and partnerships: ads@worldframe.news. Privacy requests: privacy@worldframe.news.',
        ]);
    }

    public function privacy(): Response
    {
        return Inertia::render('public/page', [
            'title' => 'Privacy Policy',
            'updated_at' => 'December 16, 2026',
            'sections' => [
                [
                    'heading' => '1. Overview',
                    'body' => 'This Privacy Policy explains how Worldframe (“we”, “us”) collects, uses, and shares personal information when you visit worldframe.news, create an account, subscribe to our newsletter, or otherwise interact with our services. By using the site, you acknowledge this policy.',
                ],
                [
                    'heading' => '2. Information we collect',
                    'body' => "Account data: name, email address, and password (stored hashed) when you register.\n\nNewsletter data: email address and subscription status when you opt in, plus unsubscribe preferences.\n\nUsage and technical data: IP address, browser type, device information, referring URLs, pages viewed, and timestamps in standard server and security logs.\n\nContent interactions: search queries you submit on the site, and (if you contact us) the contents of messages you send to our email addresses.\n\nAdvertising: we may process limited technical data needed to deliver house or partner ad creatives in labeled slots; we do not sell personal data.",
                ],
                [
                    'heading' => '3. How we use information',
                    'body' => "We use personal information to:\n• operate, secure, and improve the Worldframe website and reader accounts;\n• send newsletters and service messages you request or that are necessary for your account;\n• respond to tips, corrections, and support requests;\n• measure aggregate readership and prevent abuse, fraud, and service degradation;\n• comply with legal obligations.",
                ],
                [
                    'heading' => '4. Legal bases (where applicable)',
                    'body' => 'Where laws such as the GDPR apply, we rely on: performance of a contract (accounts); consent (newsletters and optional cookies where used); legitimate interests (security, analytics in aggregate form, and improving the service); and legal obligation when required.',
                ],
                [
                    'heading' => '5. Sharing',
                    'body' => 'We do not sell your personal information. We may share data with service providers who help us host the site, send email, store data, or monitor uptime — only as needed to perform those services and under confidentiality obligations. We may disclose information if required by law, to protect rights and safety, or in connection with a merger or asset transfer, with notice where required.',
                ],
                [
                    'heading' => '6. Cookies and similar technologies',
                    'body' => 'We use essential cookies or local storage for sessions, authentication, and security. We may use limited analytics or preference storage to understand how the site is used. You can control cookies through your browser settings; blocking essential cookies may limit account features.',
                ],
                [
                    'heading' => '7. Retention',
                    'body' => 'Account data is kept while your account remains active and for a reasonable period afterward for backups, dispute resolution, and legal compliance. Newsletter emails are retained until you unsubscribe, plus a short period to honor suppression lists. Server logs are kept for security and operational periods appropriate to those purposes.',
                ],
                [
                    'heading' => '8. Security',
                    'body' => 'We use industry-standard measures such as HTTPS, hashed passwords, and access controls. No method of transmission or storage is completely secure; please use a strong unique password for your account.',
                ],
                [
                    'heading' => '9. Your rights',
                    'body' => 'Depending on your location, you may have rights to access, correct, delete, or export personal data; to object to or restrict certain processing; and to withdraw consent (for example, unsubscribe from the newsletter). To make a request, email privacy@worldframe.news. We may need to verify your identity before fulfilling a request. You may also lodge a complaint with a supervisory authority where available.',
                ],
                [
                    'heading' => '10. Children',
                    'body' => 'Worldframe is not directed to children under 16 (or the minimum age required in your jurisdiction). We do not knowingly collect personal information from children. If you believe a child has provided data, contact us and we will delete it.',
                ],
                [
                    'heading' => '11. International transfers',
                    'body' => 'We may process information on servers located outside your country. Where required, we use appropriate safeguards for cross-border transfers.',
                ],
                [
                    'heading' => '12. Changes',
                    'body' => 'We may update this Privacy Policy from time to time. The “Last updated” date at the top will change when we do. Continued use of the site after an update constitutes acceptance of the revised policy where permitted by law.',
                ],
                [
                    'heading' => '13. Contact',
                    'body' => 'Privacy questions and requests: privacy@worldframe.news. General contact details are listed on our Contact page.',
                ],
            ],
        ]);
    }

    public function terms(): Response
    {
        return Inertia::render('public/page', [
            'title' => 'Terms of Use',
            'updated_at' => 'December 16, 2026',
            'sections' => [
                [
                    'heading' => '1. Acceptance',
                    'body' => 'By accessing or using Worldframe (the “Service”), you agree to these Terms of Use and our Privacy Policy. If you do not agree, do not use the Service.',
                ],
                [
                    'heading' => '2. The Service',
                    'body' => 'Worldframe publishes world news, analysis, opinion, and related media for personal reading. Features may include article pages, search, newsletters, reader accounts, and labeled advertising slots. We may change, suspend, or discontinue features at any time.',
                ],
                [
                    'heading' => '3. Accounts',
                    'body' => 'You must provide accurate registration information and keep your credentials confidential. You are responsible for activity under your account. We may suspend or terminate accounts that violate these Terms or that present a security or abuse risk.',
                ],
                [
                    'heading' => '4. Newsletter',
                    'body' => 'If you subscribe, you consent to receive editorial emails from Worldframe. You may unsubscribe at any time via the link in each message or by contacting us. Transactional messages related to your account may still be sent when necessary.',
                ],
                [
                    'heading' => '5. Acceptable use',
                    'body' => "You agree not to:\n• scrape, harvest, or systematically download content in a way that degrades service or circumvents access controls;\n• attempt unauthorized access to systems, accounts, or data;\n• interfere with site security or availability (including abuse of forms or APIs);\n• use the Service for unlawful, harmful, or fraudulent purposes;\n• misrepresent affiliation with Worldframe.\n\nAutomated access for indexing by bona fide public search engines is allowed within normal polite crawling rates.",
                ],
                [
                    'heading' => '6. Intellectual property',
                    'body' => 'Articles, branding, logos, layout, and other materials on Worldframe are owned by Worldframe or its licensors and are protected by copyright and other laws. You may view and share links for personal, non-commercial use. Any other reproduction, redistribution, or commercial reuse requires prior written permission unless expressly allowed (for example, fair dealing / fair use under applicable law).',
                ],
                [
                    'heading' => '7. User submissions',
                    'body' => 'If you send tips, corrections, or other materials, you grant Worldframe a non-exclusive license to use them for news gathering and site operations. Do not submit confidential or infringing material. Tips may be used without compensation unless we agree otherwise in writing.',
                ],
                [
                    'heading' => '8. Editorial independence and advertising',
                    'body' => 'Advertising and sponsorship do not control editorial decisions. Ads are labeled. Opinions reflect their authors and are separate from news reporting. Advertisers must comply with our policies and applicable law; we may refuse or remove creatives.',
                ],
                [
                    'heading' => '9. Disclaimers',
                    'body' => 'Content is provided for general information and may be incomplete or change as events develop. Verify critical facts with primary sources before relying on them. THE SERVICE IS PROVIDED “AS IS” AND “AS AVAILABLE” WITHOUT WARRANTIES OF ANY KIND, EXPRESS OR IMPLIED, TO THE FULLEST EXTENT PERMITTED BY LAW.',
                ],
                [
                    'heading' => '10. Limitation of liability',
                    'body' => 'To the fullest extent permitted by law, Worldframe and its contributors are not liable for indirect, incidental, special, consequential, or punitive damages, or for loss of profits, data, or goodwill, arising from your use of the Service. Our aggregate liability for claims relating to the Service shall not exceed the greater of (a) amounts you paid us (if any) in the twelve months before the claim or (b) one hundred U.S. dollars (USD $100).',
                ],
                [
                    'heading' => '11. Indemnity',
                    'body' => 'You agree to indemnify and hold harmless Worldframe from claims arising out of your misuse of the Service, your violation of these Terms, or your infringement of others’ rights.',
                ],
                [
                    'heading' => '12. Third-party links and embeds',
                    'body' => 'The Service may link to or embed third-party sites, videos, or tools. We are not responsible for their content, policies, or practices. Your use of third-party services is governed by their terms.',
                ],
                [
                    'heading' => '13. Changes',
                    'body' => 'We may revise these Terms by posting an updated version with a new “Last updated” date. Continued use after changes become effective constitutes acceptance where permitted by law. If you disagree, stop using the Service.',
                ],
                [
                    'heading' => '14. Governing law',
                    'body' => 'These Terms are governed by the laws applicable to our publishing operations, without regard to conflict-of-law rules, except where mandatory consumer protections in your country apply. Courts in that jurisdiction shall have exclusive venue for disputes, subject to those protections.',
                ],
                [
                    'heading' => '15. Contact',
                    'body' => 'Questions about these Terms: newsroom@worldframe.news. Advertising: ads@worldframe.news. Privacy: privacy@worldframe.news.',
                ],
            ],
        ]);
    }
}
