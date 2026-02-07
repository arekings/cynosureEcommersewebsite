<?php
$page_title = "Contact Us";
include 'header.php';
?>

<!-- Hero Section -->
<section class="relative min-h-[60vh] flex items-center overflow-hidden bg-gradient-to-br from-purple-900 via-pink-800 to-orange-700">
    <div class="absolute inset-0 opacity-20">
        <div class="absolute top-20 left-20 w-96 h-96 bg-purple-500 rounded-full mix-blend-multiply filter blur-3xl animate-blob"></div>
        <div class="absolute top-40 right-20 w-72 h-72 bg-pink-500 rounded-full mix-blend-multiply filter blur-3xl animate-blob animation-delay-2000"></div>
        <div class="absolute bottom-20 left-1/3 w-80 h-80 bg-orange-500 rounded-full mix-blend-multiply filter blur-3xl animate-blob animation-delay-4000"></div>
    </div>
    
    <div class="container mx-auto px-4 relative z-10">
        <div class="text-center">
            <span class="inline-block px-6 py-3 bg-white/10 backdrop-blur-sm rounded-full text-white text-lg font-bold mb-6">
                <i class="fas fa-envelope text-yellow-400 mr-2"></i>Contact Us
            </span>
            <h1 class="text-4xl md:text-6xl font-bold text-white mb-4 leading-tight">
                Get In<br>
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-yellow-400 to-orange-500">Touch</span>
            </h1>
            <p class="text-xl text-white/80 mb-8 max-w-2xl mx-auto">
                Have questions about our products, services, or investment opportunities? Our team is here to help you with everything you need.
            </p>
        </div>
    </div>
</section>

<!-- Contact Section -->
<section class="py-20 bg-gradient-to-b from-gray-50 to-white">
    <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
            <!-- Contact Form -->
            <div class="lg:w-1/2">
                <div class="bg-white rounded-3xl shadow-xl p-8 border border-gray-100">
                    <h2 class="text-3xl font-bold text-gray-900 mb-6 flex items-center">
                        <i class="fas fa-paper-plane text-purple-600 mr-3"></i>Send us a Message
                    </h2>
                    <p class="text-gray-600 mb-8 leading-relaxed">
                        Fill out the form below and we'll get back to you as soon as possible.
                    </p>
                    
                    <form class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-gray-700 text-sm font-semibold mb-2">First Name</label>
                                <input type="text" placeholder="Enter your first name" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 transition-all">
                            </div>
                            <div>
                                <label class="block text-gray-700 text-sm font-semibold mb-2">Last Name</label>
                                <input type="text" placeholder="Enter your last name" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 transition-all">
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 text-sm font-semibold mb-2">Email Address</label>
                            <input type="email" placeholder="Enter your email address" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 transition-all">
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 text-sm font-semibold mb-2">Phone Number</label>
                            <input type="tel" placeholder="Enter your phone number" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 transition-all">
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 text-sm font-semibold mb-2">Subject</label>
                            <select class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 transition-all">
                                <option>Select a subject</option>
                                <option>General Inquiry</option>
                                <option>Product Support</option>
                                <option>Investment Opportunity</option>
                                <option>Partnership</option>
                                <option>Other</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 text-sm font-semibold mb-2">Message</label>
                            <textarea rows="5" placeholder="Enter your message here..." class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 transition-all resize-none"></textarea>
                        </div>
                        
                        <button type="submit" class="w-full py-4 bg-gradient-to-r from-purple-600 to-pink-600 text-white rounded-xl font-semibold hover:from-purple-700 hover:to-pink-700 transition-all transform hover:scale-105 shadow-lg">
                            <i class="fas fa-paper-plane mr-2"></i>Send Message
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Contact Information -->
            <div class="lg:w-1/2 space-y-8">
                <div class="bg-gradient-to-br from-green-500 to-emerald-600 rounded-3xl p-8 shadow-xl text-white">
                    <div class="flex items-center mb-6">
                        <div class="w-16 h-16 bg-white/20 backdrop-blur-sm rounded-2xl flex items-center justify-center">
                            <i class="fab fa-whatsapp text-4xl text-green-600"></i>
                        </div>
                        <h3 class="text-2xl font-bold mb-2">WhatsApp Support</h3>
                        <p class="text-green-100">Need immediate assistance? Chat with us on WhatsApp!</p>
                        <a href="https://wa.me/254712789477" target="_blank" class="inline-flex items-center px-6 py-3 bg-white text-green-700 rounded-full font-semibold hover:bg-green-100 transition-all transform hover:scale-105 shadow-lg">
                            <i class="fab fa-whatsapp mr-2 text-xl"></i>Chat on WhatsApp
                        </a>
                    </div>
                </div>
                
                <div class="bg-white rounded-3xl p-8 shadow-xl border border-gray-100">
                    <h3 class="text-2xl font-bold text-gray-900 mb-6 flex items-center">
                        <i class="fas fa-map-marker-alt text-purple-600 mr-3"></i>Our Location
                    </h3>
                    <p class="text-gray-600 mb-6 leading-relaxed">
                        Visit our office for in-person assistance and consultations.
                    </p>
                    <div class="space-y-4">
                        <div class="flex items-start">
                            <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center mr-4">
                                <i class="fas fa-building text-purple-600"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-800">Cynosure Ventures</h4>
                                <p class="text-gray-600 text-sm">Lonak Business Center, Kasarani, Nairobi</p>
                            </div>
                        </div>
                        <div class="flex items-start">
                            <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-4">
                                <i class="fas fa-phone text-blue-600"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-800">Phone</h4>
                                <p class="text-gray-600 text-sm">+254 712789477</p>
                            </div>
                        </div>
                        <div class="flex items-start">
                            <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center mr-4">
                                <i class="fas fa-envelope text-green-600"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-800">Email</h4>
                                <p class="text-gray-600 text-sm">info@cynosureventures.co.ke</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-3xl p-8 shadow-xl border border-gray-100">
                    <h3 class="text-2xl font-bold text-gray-900 mb-6 flex items-center">
                        <i class="fas fa-clock text-purple-600 mr-3"></i>Business Hours
                    </h3>
                    <p class="text-gray-600 mb-6 leading-relaxed">
                        Our team is available during business hours to assist you.
                    </p>
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-600 text-sm">Monday - Friday</p>
                                <p class="font-bold text-gray-800">8:00 AM - 10:00 PM</p>
                            </div>
                            <div>
                                <p class="text-gray-600 text-sm">Saturday</p>
                                <p class="font-bold text-gray-800">9:00 AM - 2:00 PM</p>
                            </div>
                            <div>
                                <p class="text-gray-600 text-sm">Sunday</p>
                                <p class="font-bold text-gray-800">Closed</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
    @keyframes blob {
        0%, 100% {
            transform: translate(0, 0) scale(1);
        }
        33% {
            transform: translate(30px, -50px) scale(1.1);
        }
        66% {
            transform: translate(-20px, 20px) scale(0.9);
        }
    }

    .animate-blob {
        animation: blob 7s infinite;
    }

    .animation-delay-2000 {
        animation-delay: 2s;
    }

    .animation-delay-4000 {
        animation-delay: 4s;
    }
</style>

<?php include 'footer.php'; ?>