<?php
$page_title = "About Us";
include 'header.php';
?>

<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold text-gray-800 mb-8">About Cynosure Ventures</h1>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-12">
        <div>
            <div class="bg-white rounded-lg shadow-sm p-8">
                <h2 class="text-2xl font-semibold text-gray-800 mb-4">Our Story</h2>
                <p class="text-gray-600 mb-4">
                    Cynosure Ventures was founded with a simple mission: to provide quality products at affordable prices while delivering exceptional customer service. We believe that everyone deserves access to great products without breaking the bank.
                </p>
                <p class="text-gray-600">
                    Since our inception, we have grown from a small local business to a trusted marketplace serving customers across Kenya and beyond. Our commitment to quality, reliability, and customer satisfaction remains at the heart of everything we do.
                </p>
            </div>
        </div>

        <div>
            <div class="bg-gradient-to-br from-purple-600 to-pink-600 rounded-lg shadow-sm p-8 text-white">
                <h2 class="text-2xl font-semibold mb-4">Our Mission</h2>
                <p class="mb-4">
                    To be the most trusted and customer-centric marketplace, offering a wide range of quality products that enhance the lives of our customers.
                </p>
                <h3 class="text-xl font-semibold mb-2">Our Vision</h3>
                <p>
                    To become East Africa's leading e-commerce platform, known for reliability, quality, and exceptional customer experience.
                </p>
            </div>
        </div>
    </div>

    <div class="mb-12">
        <h2 class="text-2xl font-bold text-gray-800 mb-6 text-center">Why Choose Us?</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white rounded-lg shadow-sm p-6 text-center">
                <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-shield-alt text-2xl text-blue-600"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-800 mb-2">Quality Guaranteed</h3>
                <p class="text-gray-600">We source only the best products from trusted suppliers to ensure quality and satisfaction.</p>
            </div>

            <div class="bg-white rounded-lg shadow-sm p-6 text-center">
                <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-truck text-2xl text-green-600"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-800 mb-2">Fast Delivery</h3>
                <p class="text-gray-600">Quick and reliable delivery services to get your orders to you in no time.</p>
            </div>

            <div class="bg-white rounded-lg shadow-sm p-6 text-center">
                <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-headset text-2xl text-purple-600"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-800 mb-2">24/7 Support</h3>
                <p class="text-gray-600">Our dedicated customer support team is always ready to assist you.</p>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-sm p-8">
        <h2 class="text-2xl font-bold text-gray-800 mb-6 text-center">Our Values</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="flex items-start space-x-4">
                <div class="w-10 h-10 bg-blue-600 rounded-full flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-check text-white"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-800 mb-1">Customer First</h3>
                    <p class="text-gray-600">Our customers are at the center of everything we do. Your satisfaction is our priority.</p>
                </div>
            </div>

            <div class="flex items-start space-x-4">
                <div class="w-10 h-10 bg-blue-600 rounded-full flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-check text-white"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-800 mb-1">Integrity</h3>
                    <p class="text-gray-600">We conduct our business with honesty, transparency, and ethical practices.</p>
                </div>
            </div>

            <div class="flex items-start space-x-4">
                <div class="w-10 h-10 bg-blue-600 rounded-full flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-check text-white"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-800 mb-1">Innovation</h3>
                    <p class="text-gray-600">We continuously improve and innovate to provide better services and products.</p>
                </div>
            </div>

            <div class="flex items-start space-x-4">
                <div class="w-10 h-10 bg-blue-600 rounded-full flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-check text-white"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-800 mb-1">Excellence</h3>
                    <p class="text-gray-600">We strive for excellence in every aspect of our business operations.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
