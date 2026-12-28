<footer class="mkt__footer">
    <div class="mkt__container">
        <div class="mkt__footer-top">
            <div class="mkt__footer-brand">
                <img src="{{ asset('images/logo.png') }}" alt="Mavira Health">
                <p>A powerful QR code generator and mobile engagement platform for creating mobile interactive experiences that educate, inform and sell.</p>
            </div>
            <div>
                <h4>Company</h4>
                <ul>
                    <li><a href="{{ route('marketing.home') }}">Home</a></li>
                    <li><a href="{{ route('marketing.pricing') }}">Pricing</a></li>
                    <li><a href="{{ route('marketing.faq') }}">FAQ</a></li>
                    <li><a href="{{ route('marketing.workplace') }}">The Workplace</a></li>
                    <li><a href="{{ route('marketing.mobileVideo') }}">Mobile video</a></li>
                </ul>
            </div>
            <div>
                <h4>Support</h4>
                <ul>
                    <li><a href="{{ route('marketing.contact') }}">Contact us</a></li>
                    <li><a href="{{ route('marketing.enquiry') }}">Solutions enquiry</a></li>
                    <li><a href="{{ route('marketing.how-to') }}">How to</a></li>
                    <li><a href="{{ route('marketing.terms') }}">Terms &amp; Conditions</a></li>
                    <li><a href="{{ route('marketing.privacy') }}">Privacy Policy</a></li>
                </ul>
            </div>
        </div>
        <div class="mkt__footer-bottom">
            <span class="aus"><img src="{{ asset('images/aus-map-icon.png') }}" alt=""> An Australian Innovation</span>
            <span>&copy; {{ date('Y') }} Mavira Health Technologies. Powered by Mavira Health.</span>
        </div>
    </div>
</footer>
