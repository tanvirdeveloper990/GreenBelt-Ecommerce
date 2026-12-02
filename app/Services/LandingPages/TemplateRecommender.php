<?php

namespace App\Services\LandingPages;

use App\Models\LandingPageTemplate;

/**
 * Suggests templates for a product from its category, name and description (Bangla + English
 * keywords). The customer can always pick any template.
 */
class TemplateRecommender
{
    /** system_key => [keywords, design style label] */
    public const RULES = [
        'furniture' => [['sofa', 'couch', 'sectional', 'recliner', 'lounge', 'armchair', 'living room', 'সোফা', 'সোফাসেট', 'ডিভান', 'লিভিং'], 'Luxury premium'],
        'bedroom' => [['bed', 'mattress', 'bedroom', 'pillow', 'headboard', 'খাট', 'বেড', 'ম্যাট্রেস', 'তোশক', 'বালিশ', 'বেডরুম'], 'Calm modern'],
        'dining' => [['dining', 'dinner table', 'dining chair', 'ডাইনিং', 'খাবার টেবিল'], 'Elegant classic'],
        'lead' => [['office', 'desk', 'office chair', 'workstation', 'executive', 'ergonomic', 'conference', 'অফিস', 'ডেস্ক', 'চেয়ার', 'ওয়ার্কস্টেশন'], 'Corporate professional'],
        'product-classic' => [['wood', 'wooden', 'teak', 'mahogany', 'oak', 'solid wood', 'furniture', 'table', 'কাঠ', 'সেগুন', 'মেহগনি', 'আসবাব', 'ফার্নিচার', 'টেবিল'], 'Natural wooden'],
        'decor' => [['decor', 'lamp', 'light', 'vase', 'shelf', 'wall art', 'frame', 'cushion', 'rug', 'curtain', 'ডেকর', 'ল্যাম্প', 'শেল্ফ', 'ফুলদানি', 'পর্দা', 'কুশন'], 'Warm minimal'],
        'wardrobe' => [['wardrobe', 'almirah', 'closet', 'cabinet', 'storage', 'drawer', 'showcase', 'আলমারি', 'ওয়ার্ডরোব', 'ক্যাবিনেট', 'ড্রয়ার', 'শোকেস'], 'Clean modern'],
        'seasonal' => [['package', 'bundle', 'full home', 'combo set', 'প্যাকেজ', 'কম্বো', 'সেট'], 'Bold marketing'],
        'electronics' => [['phone', 'smartphone', 'mobile', 'laptop', 'tablet', 'headphone', 'earbuds', 'earphone', 'speaker', 'charger', 'gadget', 'camera', 'smartwatch', 'electronics', 'মোবাইল', 'ফোন', 'ল্যাপটপ', 'হেডফোন', 'চার্জার', 'গ্যাজেট', 'ইলেকট্রনিক্স'], 'Dark tech'],
        'fashion' => [['shirt', 'tshirt', 't-shirt', 'saree', 'sari', 'kurti', 'panjabi', 'dress', 'jeans', 'pant', 'hoodie', 'jacket', 'clothing', 'fashion', 'three piece', 'শাড়ি', 'কুর্তি', 'পাঞ্জাবি', 'শার্ট', 'প্যান্ট', 'থ্রি পিস', 'পোশাক', 'জামা'], 'Editorial fashion'],
        'beauty' => [['skin', 'skincare', 'serum', 'cream', 'lotion', 'face wash', 'facewash', 'cosmetic', 'makeup', 'lipstick', 'sunscreen', 'shampoo', 'hair oil', 'beauty', 'স্কিন', 'ক্রিম', 'সিরাম', 'লোশন', 'ফেসওয়াশ', 'মেকআপ', 'কসমেটিক', 'সৌন্দর্য'], 'Soft feminine'],
        'watches' => [['watch', 'wrist', 'chronograph', 'ঘড়ি'], 'Dark luxury'],
        'shoes' => [['shoe', 'shoes', 'sneaker', 'sandal', 'boot', 'loafer', 'slipper', 'footwear', 'জুতা', 'স্যান্ডেল', 'স্নিকার'], 'Bold sporty'],
        'food' => [['food', 'grocery', 'rice', 'oil', 'honey', 'ghee', 'spice', 'masala', 'mango', 'fruit', 'vegetable', 'dates', 'nuts', 'tea', 'pickle', 'achar', 'fish', 'dry fish', 'খাবার', 'চাল', 'তেল', 'মধু', 'ঘি', 'মসলা', 'আম', 'ফল', 'খেজুর', 'বাদাম', 'চা', 'আচার', 'শুঁটকি', 'মাছ', 'মুদি'], 'Fresh natural'],
        'baby' => [['baby', 'kids', 'kid', 'toddler', 'diaper', 'toy', 'infant', 'newborn', 'শিশু', 'বাচ্চা', 'বেবি', 'ডায়াপার', 'খেলনা'], 'Soft playful'],
        'digital' => [['appliance', 'blender', 'oven', 'microwave', 'fridge', 'refrigerator', 'washing machine', 'rice cooker', 'kettle', 'iron', 'fan', 'air fryer', 'stove', 'ব্লেন্ডার', 'ওভেন', 'ফ্রিজ', 'রাইস কুকার', 'কেটলি', 'ফ্যান', 'চুলা'], 'Clean professional'],
        'jewelry' => [['jewelry', 'jewellery', 'ring', 'necklace', 'earring', 'bracelet', 'gold', 'silver', 'diamond', 'pendant', 'গহনা', 'আংটি', 'নেকলেস', 'কানের দুল', 'চুড়ি', 'সোনা', 'রুপা'], 'Elegant classic'],
        'sports' => [['fitness', 'gym', 'dumbbell', 'yoga', 'sport', 'football', 'cricket', 'cycle', 'treadmill', 'exercise', 'ফিটনেস', 'জিম', 'ব্যায়াম', 'ফুটবল', 'ক্রিকেট', 'খেলা'], 'Bold sporty'],
        'bags' => [['bag', 'backpack', 'handbag', 'purse', 'wallet', 'luggage', 'suitcase', 'tote', 'ব্যাগ', 'ব্যাকপ্যাক', 'পার্স', 'ওয়ালেট', 'লাগেজ'], 'Refined classic'],
        'sales' => [['sale', 'offer', 'discount', 'flash', 'campaign', 'deal', 'অফার', 'ছাড়', 'সেল', 'ডিল'], 'Bold marketing'],
    ];

    /**
     * @return array{best: ?array, alternatives: array, ranking: array}
     */
    public function recommend(array $products, string $mode = 'single', string $campaign = ''): array
    {
        $templates = LandingPageTemplate::where('kind', 'page')->get(['id', 'name', 'category', 'system_key', 'thumbnail', 'is_system', 'description'])->keyBy('system_key');
        $scores = [];
        foreach (self::RULES as $key => [$words]) {
            $scores[$key] = ['score' => 0, 'matched' => []];
        }
        $fields = [];
        foreach ($products as $p) {
            $fields[] = [mb_strtolower(implode(' ', array_filter([$p['category'], $p['subcategory'], $p['child_category']]))), 4];
            $fields[] = [mb_strtolower($p['name']), 3];
            $fields[] = [mb_strtolower(implode(' ', $p['description_points'] ?: [mb_substr($p['description_text'], 0, 600)])), 1];
        }
        $fields[] = [mb_strtolower($campaign), 3];
        foreach (self::RULES as $key => [$words]) {
            foreach ($words as $word) {
                foreach ($fields as [$text, $weight]) {
                    if ($text !== '' && preg_match('/(^|[^\p{L}])'.preg_quote(mb_strtolower($word), '/').'/u', $text)) {
                        $scores[$key]['score'] += $weight;
                        $scores[$key]['matched'][$word] = true;
                    }
                }
            }
        }
        if ($mode === 'campaign' || $mode === 'category') {
            $scores['sales']['score'] += 3;
        }
        if ($mode === 'bundle') {
            $scores['seasonal']['score'] += 3;
        }
        // Furniture products that are not clearly a sofa/bed/etc. fall back to the wooden furniture page.
        $furnitureHit = array_sum(array_map(fn ($k) => $scores[$k]['score'], TemplateLibrary::FURNITURE));
        if ($furnitureHit > 0) {
            $scores['product-classic']['score'] += 1;
        }
        uasort($scores, fn ($a, $b) => $b['score'] <=> $a['score']);
        $ranking = [];
        foreach ($scores as $key => $row) {
            $template = $templates->get($key);
            if (! $template) {
                continue;
            }
            $ranking[] = [
                'id' => $template->id, 'key' => $key, 'name' => $template->name, 'category' => $template->category, 'thumbnail' => $template->thumbnail,
                'score' => $row['score'], 'matched' => array_keys($row['matched']), 'style' => self::RULES[$key][1],
                'reason' => $row['score'] > 0 ? 'Matches: '.implode(', ', array_slice(array_keys($row['matched']), 0, 4)) : 'General purpose',
            ];
        }
        $best = ($ranking[0]['score'] ?? 0) > 0 ? $ranking[0] : ($ranking ? collect($ranking)->firstWhere('key', $mode === 'single' ? 'product-classic' : 'sales') : null);

        return ['best' => $best, 'alternatives' => array_values(array_filter(array_slice($ranking, 0, 6), fn ($r) => $r['score'] > 0 && $r['id'] !== ($best['id'] ?? null))), 'ranking' => $ranking];
    }
}
