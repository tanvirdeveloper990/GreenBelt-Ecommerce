<?php

namespace Database\Seeders;

use App\Models\Policy;
use Illuminate\Database\Seeder;

class EnglishStorePoliciesSeeder extends Seeder
{
    public function run(): void
    {
        $translations = [
            'about-us' => <<<'HTML'
<h2>About Chowdhry Mart</h2>
<p>Welcome to Chowdhry Mart. Browse product details, prices and availability to find the right products for you. We aim to make online shopping simple and straightforward.</p>
<h3>Find the right product</h3>
<p>Shop by category, brand, color or size. Before ordering, check the description, your selected option and the total. Contact us if you need more information about a product.</p>
<h3>From order to delivery</h3>
<p>Add products to your cart and provide your name, number and address. Checkout shows the available payment methods and delivery charges. Registered customers can view their order details from their account.</p>
<h3>Our commitment</h3>
<p>We aim to provide clear product information and order updates, and to help resolve issues when they arise. See our delivery, return and refund policies for details.</p>
HTML,
            'delivery-policy' => <<<'HTML'
<h2>Delivery Policy</h2>
<p>Before placing your order, check your address, contact number and the delivery charge shown at checkout.</p>
<h3>Address and charges</h3>
<p>Select the correct delivery area, inside or outside Dhaka. Checkout shows the delivery charge and total according to your selection and the applicable shipping settings. Contact us before dispatch if anything needs to change.</p>
<h3>Dispatch and timing</h3>
<p>We arrange dispatch after checking order details, availability and payment where applicable. Contact us with your order number for an estimate. Timing may vary due to the courier, destination, holidays or unexpected events. Delivery on a specific day is not guaranteed.</p>
<h3>Receiving your order</h3>
<p>Answer the courier's call and inspect the outside of the package when it arrives. If the package is damaged or the product is incorrect, keep photos of the package, label and product and contact us promptly.</p>
<h3>Unsuccessful delivery</h3>
<p>If the address is incorrect, the courier cannot reach you, or you cannot accept delivery, we will discuss and confirm any redelivery arrangements and charges first.</p>
HTML,
            'return-policy' => <<<'HTML'
<h2>Return and Exchange Policy</h2>
<p>Contact us promptly with your order number if you receive a wrong or damaged item, or one that differs materially from its description. Requests are reviewed based on the item's condition and the details of the issue.</p>
<h3>What to include</h3>
<ul><li>Your order number and the phone number used at checkout.</li><li>A clear description of the issue and photos of the item, packaging and label.</li><li>The date you received the item and whether you prefer an exchange or refund.</li></ul>
<h3>Item condition</h3>
<p>Keep the product unused, unwashed and unaltered while we review the request. Keep the original packaging, tags, accessories and invoice where available. Damage from use or misuse may fall outside the standard return policy.</p>
<h3>Sending back an item</h3>
<p>Wait for our return instructions and confirmed address before shipping. We will confirm the return window, courier method and responsibility for charges when reviewing your request.</p>
<h3>Review and resolution</h3>
<p>After reviewing the returned item and reported issue, we will confirm an exchange subject to availability or an approved refund. Check color and size details before ordering if you are unsure.</p>
HTML,
            'refund-policy' => <<<'HTML'
<h2>Refund Policy</h2>
<p>We consider refunds for approved returns, items we cannot supply and verified overpayments. Order and payment details are checked before a refund is issued.</p>
<h3>Requesting a refund</h3>
<p>Provide your order number, contact details and the transaction reference where applicable. Keep PINs, one-time codes, passwords and full card details private.</p>
<h3>Refund amount</h3>
<p>We confirm the amount after reviewing the approved product value, discounts and any applicable delivery or return charges. A canceled cash-on-delivery order that was never paid generally requires no refund of the product price.</p>
<h3>Method and timing</h3>
<p>Where possible, we refund through the original payment method. For an approved cash-on-delivery refund, we confirm another suitable method. We provide an estimate after approval. Bank or payment provider processing times may vary.</p>
<h3>Payment taken without order confirmation</h3>
<p>Before paying again, check the order status and contact us with the transaction reference. A refund cannot be confirmed until the payment has been verified.</p>
HTML,
            'terms-and-conditions' => <<<'HTML'
<h2>Terms and Conditions</h2>
<p>Read these terms and the delivery, return, refund and privacy policies when using Chowdhry Mart or placing an order.</p>
<h3>Product information and prices</h3>
<p>Prices are shown in Bangladeshi taka. Check descriptions, stock, options, discounts and delivery charges before ordering. Colors can vary slightly depending on screens and lighting. If we discover an important error in product details or pricing before dispatch, we will contact you about correcting or canceling the order.</p>
<h3>Orders and payment</h3>
<p>Provide the correct name, phone number and delivery address. Use an available payment method at checkout. Online payment and order acceptance may be verified separately. Contact us promptly to change or cancel an order. After dispatch, the return process may apply.</p>
<h3>Account security</h3>
<p>Keep your login details private. Change your password and tell us if you notice suspicious activity. False information, fraudulent orders and misuse of the service are prohibited.</p>
<h3>Support and updates</h3>
<p>Contact us with your order details if you find a discrepancy or have a dispute. We will review the details and work to resolve it. These terms may be updated as the service changes. Contact us if you need to clarify how a change applies to an existing order.</p>
HTML,
            'privacy-policy' => <<<'HTML'
<h2>Privacy Policy</h2>
<p>This policy explains how Chowdhry Mart uses customer information.</p>
<h3>Information we use</h3>
<p>We process the name, email, phone number, address, items ordered and payment status provided during account creation or ordering. We may store IP addresses for security and to prevent abuse. If you use Google or Facebook sign-in, we may receive permitted identity and profile information from that provider.</p>
<h3>How we use it</h3>
<ul><li>Manage accounts, verify orders and deliver purchases.</li><li>Verify payment status and assist with returns and refunds.</li><li>Respond to customer inquiries, protect the service and prevent fraud.</li></ul>
<h3>Who receives information</h3>
<p>We may share limited order information with couriers, payment providers and relevant sellers as needed to fulfill your order. For online payments, review the payment provider's privacy terms as well.</p>
<h3>Cookies and measurement</h3>
<p>Cookies or browser storage support sign-in, sessions and shopping carts. If enabled in store settings, Meta Pixel or Google Tag Manager may measure site usage. You can use your browser's cookie controls, although some features may then be limited.</p>
<h3>Corrections and requests</h3>
<p>You can update profile information in your account. Contact us to learn about your information or request deletion. We review identity and order, accounting or security requirements before responding. Keep sensitive payment information private when contacting us by email or phone.</p>
HTML,
        ];

        foreach ($translations as $slug => $content) {
            $policy = Policy::where('slug', $slug)->first();
            if ($policy && preg_match('/\p{Bengali}/u', $policy->content ?? '')) {
                $policy->update(['content' => $content.'<h3>Contact</h3><p>Visit <a href="/contact">Contact Us</a> for our email, phone number and address. Include your order number when asking about an order.</p>']);
            }
        }
    }
}
