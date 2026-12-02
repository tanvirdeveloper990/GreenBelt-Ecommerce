<?php

namespace App\Services\LandingPages;

use App\Models\LandingPageTemplate;

class CategoryTemplateDesigns
{
    private const BRIEFS = [
        'furniture' => ['Spaces worth coming home to', ['Living room', 'Dining room', 'Bedroom'], [1, 22, 13], '#78513e', '#f6efe8'],
        'electronics' => ['Tech for the way you work and play', ['Mobile devices', 'Personal audio', 'Desk setup'], [60, 61, 63], '#354c99', '#eef2fc'],
        'fashion' => ['Pieces to build your wardrobe around', ['Everyday layers', 'Seasonal looks', 'Occasion edits'], [69, 73, 76], '#7c3f54', '#f9edf1'],
        'beauty' => ['Beauty that fits your routine', ['Skincare', 'Makeup', 'Fragrance'], ['skincare-1', 'makeup-2', 'fragrance'], '#8c3c5d', '#fbecf2'],
        'watches' => ['The finishing touch for every day', ['Classic dials', 'Modern cases', 'Everyday straps'], [85, 87, 91], '#735937', '#f8f2e9'],
        'shoes' => ['Find your next everyday pair', ['Weekend sneakers', 'Casual staples', 'Statement pairs'], [92, 93, 95], '#66438c', '#f5effb'],
        'food' => ['Good things for your table', ['Fresh produce', 'Pantry staples', 'Meal essentials'], [100, 104, 105], '#486238', '#f2f7e9'],
        'baby' => ['Thoughtful picks for life with little ones', ['Nursery essentials', 'Everyday care', 'Gift ideas'], [108, 109, 112], '#785174', '#faeef7'],
        'appliances' => ['Make everyday tasks a little easier', ['Kitchen essentials', 'Countertop tools', 'Home upgrades'], [114, 116, 117], '#355a68', '#edf5f7'],
        'jewelry' => ['Small details with a lasting impression', ['Necklaces', 'Rings', 'Finishing touches'], [122, 123, 124], '#855a31', '#faf2e7'],
        'sports' => ['Set up for the way you train', ['Strength training', 'Studio sessions', 'Home workouts'], [129, 131, 132], '#39563f', '#eff5eb'],
        'bags' => ['Carry what matters', ['Everyday carry', 'Work essentials', 'Weekend travel'], [137, 136, 138], '#754936', '#f9f0ea'],
        'sales' => ['Discover the latest offers', ['Featured picks', 'Collection finds', 'More to explore'], [143, 144, 145], '#8f324b', '#faeff2'],
        'product' => ['Get to know the details before you buy', ['Explore the design', 'Compare options', 'See it up close'], [147, 146, 145], '#655286', '#f4effa'],
        'digital' => ['Tools for your next project', ['Planning resources', 'Design resources', 'Workflow tools'], [63, 64, 31], '#40568c', '#edf2fa'],
        'seasonal' => ['Fresh picks for the season', ['Seasonal highlights', 'Gifting ideas', 'Everyday finds'], [144, 146, 143], '#835132', '#fcf3e8'],
        'lead' => ['Tell us what you have in mind', ['Share your goals', 'Discuss your options', 'Plan the next step'], [30, 29, 31], '#3b625b', '#ebf5f1'],
        'skincare' => ['Build your everyday skincare routine', ['Cleanse', 'Hydrate', 'Finish'], ['cleanser', 'skincare-1', 'skincare-9'], '#8a3e62', '#f9eff4'],
        'makeup' => ['Find colors and finishes for your look', ['Lips', 'Cheeks', 'Eyes'], ['lipstick', 'makeup-2', 'makeup-5'], '#913e58', '#faedf1'],
        'haircare' => ['A routine for wash day and beyond', ['Wash', 'Condition', 'Style'], ['shampoo', 'haircare-2', 'haircare-9'], '#854d44', '#faefeb'],
        'bath-and-body' => ['Make time for your body care routine', ['Daily care', 'Moisture', 'Finishing touches'], ['lotion', 79, 84], '#88564f', '#faeee9'],
        'fragrance' => ['Find a scent that feels like you', ['Everyday scents', 'Floral notes', 'Gifting'], ['fragrance', 82, 80], '#7b4772', '#f7edf6'],
        'nail-care' => ['Color for your next manicure', ['Soft tones', 'Statement color', 'Finishing details'], ['nail-care', 77, 81], '#944558', '#fcf0f2'],
        'beauty-tools' => ['The tools behind an everyday look', ['Base brushes', 'Detail brushes', 'Finishing brushes'], ['beauty-tools', 'makeup-2', 'makeup-9'], '#855244', '#fbefe9'],
        'sun-care' => ['Make sun care part of your daily routine', ['Daily routine', 'On the go', 'Outdoor essentials'], ['sun-care', 'cleanser', 'skincare-7'], '#88602f', '#fcf3e5'],
    ];

    public function definitions(): array
    {
        $k = new TemplateKit;
        $templates = [];

        foreach (self::BRIEFS as $category => [$headline, $topics, $photos, $primary, $surface]) {
            $label = LandingPageTemplate::CATEGORIES[$category];
            $images = array_map(fn ($photo) => is_int($photo)
                ? $k->img($photo, 1400)
                : '/assets/chowdhry-mart/'.$photo.'.webp', $photos);
            $footer = $this->footer($k);
            $inquiry = in_array($category, ['lead', 'digital'], true);
            $cta = $inquiry ? 'Get in touch' : 'Order now';
            $end = $this->conversion($k, $label, $inquiry);
            $header = $k->header([['Overview', '#collection'], [$cta, '#order']], $cta);
            $intro = 'Explore '.$label.' and find the option that suits you.';
            $tiles = array_map(fn ($image, $topic) => [$image, $topic, ''], $images, $topics);

            $collection = $k->collection(['THE COLLECTION', 'Explore '.$label, ''], $tiles, 'minimal', 3);
            $templates["category-$category-collection"] = $this->page(
                $label.' Collection',
                $category,
                'An editorial split hero and a three-part '.$label.' collection.',
                $images[0],
                $primary,
                $surface,
                [$header, $k->heroSplit(['eyebrow' => $label, 'title' => $headline, 'sub' => $intro, 'image' => $images[0], 'ratio' => '1 / 1', 'cta' => $cta, 'cta2' => 'Explore the collection']), $collection, $end, $footer],
            );

            $story = $k->zigzag([
                [$images[1], $label, $topics[1], 'Explore the details and compare the available options.', []],
                [$images[2], $label, $topics[2], 'Choose what suits your needs and see the next steps below.', []],
            ], 'var(--lp-color-surface)');
            $story['advanced']['cssId'] = 'collection';
            $templates["category-$category-spotlight"] = $this->page(
                $label.' Spotlight',
                $category,
                'A full-width photo hero and alternating detail sections for '.$label.'.',
                $images[1],
                $primary,
                $surface,
                [$header, $k->heroImage(['eyebrow' => $label, 'title' => $topics[0], 'sub' => $headline, 'image' => $images[1], 'cta' => $cta, 'cta2' => 'See details', 'cta2Link' => '#collection', 'align' => 'center', 'overlay' => 'rgba(23,17,20,.58)']), $story, $end, $footer],
            );

            $campaign = $k->features(['SHOP THE EDIT', $label.' highlights'], [
                ['star', $topics[0], 'Start with the featured selection.'],
                ['layers', $topics[1], 'Compare the options that matter to you.'],
                ['package', $topics[2], 'See what else is available in the collection.'],
            ], 3, 'card', 'var(--lp-color-surface)');
            $campaign['advanced']['cssId'] = 'collection';
            $templates["category-$category-campaign"] = $this->page(
                $label.' Campaign',
                $category,
                'A collage hero and a compact campaign layout for '.$label.'.',
                $images[2],
                $primary,
                $surface,
                [$header, $k->heroCollage(['eyebrow' => $label, 'title' => $headline, 'sub' => $intro, 'images' => $images, 'cta' => $cta, 'cta2' => 'See highlights']), $campaign, $end, $footer],
            );
        }

        return $templates;
    }

    private function conversion(TemplateKit $k, string $label, bool $inquiry): array
    {
        if (! $inquiry) {
            $section = $k->order('Order from '.$label, 'Choose your options and enter your delivery details.');
            $section['children'][1]['props'] = array_replace($section['children'][1]['props'], [
                'nameLabel' => 'Full name', 'phoneLabel' => 'Phone number',
                'addressLabel' => 'Delivery address', 'buttonText' => 'Confirm order',
            ]);

            return $section;
        }

        return $k->section([
            $k->head('', 'Tell us what you need', 'Share a few details and we can help you with the next step.'),
            $k->node('form', [
                'formType' => 'lead', 'title' => '', 'showName' => true, 'showEmail' => true,
                'showPhone' => false, 'showMessage' => true, 'nameLabel' => 'Name', 'emailLabel' => 'Email',
                'messageLabel' => 'What are you looking for?', 'buttonText' => 'Send inquiry', 'layout' => 'stacked',
            ], ['width' => '100%', 'maxWidth' => '620px', 'alignSelf' => 'center']),
        ], ['bgType' => 'color', 'bgColor' => 'var(--lp-color-surface)'], ['name' => 'Inquiry form', 'advanced' => ['cssId' => 'order']]);
    }

    private function footer(TemplateKit $k): array
    {
        $footer = $k->footer('', true);
        $footer['children'][0]['props']['columns'] = [
            ['title' => 'Shop', 'links' => [['label' => 'Storefront', 'link' => '/'], ['label' => 'Products', 'link' => '/products']]],
            ['title' => 'Support', 'links' => [['label' => 'Contact', 'link' => '/contact'], ['label' => 'Track an order', 'link' => '/track-order']]],
        ];

        return $footer;
    }

    private function page(string $name, string $category, string $description, string $thumbnail, string $primary, string $surface, array $root): array
    {
        $settings = [
            'theme' => [
                'colors' => ['primary' => $primary, 'secondary' => '#241d23', 'accent' => '#e6a8bb', 'text' => '#241d23', 'muted' => '#605761', 'surface' => $surface],
                'fonts' => ['heading' => 'Playfair Display', 'body' => 'Inter'],
                'buttonRadius' => '9px',
            ],
            'seo' => ['title' => $name, 'description' => $description, 'index' => true, 'follow' => true],
        ];

        return compact('name', 'category', 'description', 'thumbnail', 'root', 'settings');
    }
}
