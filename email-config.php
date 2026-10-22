<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

// Include config to get SITE_URL constant
include_once __DIR__ . '/config.php';

require_once __DIR__ . '/vendor/autoload.php';

class EmailService
{
    private $mail;

    public function __construct()
    {
        $this->mail = new PHPMailer(true);

        // Server settings. The credentials live in the environment so that no
        // secret is stored in the repository.
        $this->mail->isSMTP();
        $this->mail->Host       = (string) env('MAIL_HOST', 'smtp.gmail.com');
        $this->mail->SMTPAuth   = env_bool('MAIL_SMTPAUTH', true);
        $this->mail->Username   = (string) env('MAIL_USERNAME', '');
        $this->mail->Password   = (string) env('MAIL_PASSWORD', '');
        $this->mail->SMTPSecure = (string) env('MAIL_ENCRYPTION', 'tls');
        $this->mail->Port       = env_int('MAIL_PORT', 587);
        $this->mail->Timeout    = env_int('MAIL_TIMEOUT', 15);

        // Sender info
        $this->mail->setFrom(
            (string) env('MAIL_FROM_ADDRESS', 'noreply@cynosureventures.co.ke'),
            (string) env('MAIL_FROM_NAME', defined('SITE_NAME') ? SITE_NAME : 'Cynosure Ventures')
        );
        $this->mail->isHTML(true);

        // Debug mode (set to 0 in production)
        $this->mail->SMTPDebug = env_int('MAIL_DEBUG', 0);
    }

    public function sendOrderConfirmation($order_data, $customer_email, $customer_name)
    {
        try {
            $this->mail->clearAddresses();
            $this->mail->addAddress($customer_email, $customer_name);
            $this->mail->Subject = 'Order Confirmation - ' . $order_data['order_number'];

            $email_content = $this->generateOrderConfirmationEmail($order_data);
            $this->mail->Body = $email_content;
            $this->mail->AltBody = $this->generatePlainTextOrderConfirmation($order_data);

            return $this->mail->send();
        } catch (Exception $e) {
            error_log("Email sending failed: " . $this->mail->ErrorInfo);
            return false;
        }
    }

    public function sendRegistrationEmail($user_email, $user_name)
    {
        try {
            $this->mail->clearAddresses();
            $this->mail->addAddress($user_email, $user_name);
            $this->mail->Subject = 'Welcome to Cynosure Market!';

            $email_content = $this->generateWelcomeEmail($user_name);
            $this->mail->Body = $email_content;
            $this->mail->AltBody = "Welcome to Cynosure Market! We're excited to have you as part of our community.";

            return $this->mail->send();
        } catch (Exception $e) {
            error_log("Registration email failed: " . $this->mail->ErrorInfo);
            return false;
        }
    }

    public function sendPasswordResetEmail($user_email, $user_name, $reset_token)
    {
        try {
            $this->mail->clearAddresses();
            $this->mail->addAddress($user_email, $user_name);
            $this->mail->Subject = 'Password Reset Request - Cynosure Market';

            $reset_link = SHOP_URL . "/reset-password.php?token=" . $reset_token;
            $email_content = $this->generatePasswordResetEmail($user_name, $reset_link);
            $this->mail->Body = $email_content;
            $this->mail->AltBody = "Click here to reset your password: " . $reset_link;

            return $this->mail->send();
        } catch (Exception $e) {
            error_log("Password reset email failed: " . $this->mail->ErrorInfo);
            return false;
        }
    }



    private function generateOrderConfirmationEmail($order_data)
    {
        $tracking_url = SHOP_URL . '/track-order.php?tracking_id=' . $order_data['order_number'];

        return '
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); color: white; padding: 20px; text-align: center; }
            .content { background: #f9f9f9; padding: 20px; }
            .order-details { background: white; padding: 20px; margin: 20px 0; border-radius: 5px; }
            .tracking-section { background: #f0f9ff; padding: 20px; margin: 20px 0; border-radius: 5px; border-left: 4px solid #3b82f6; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
            .button { background: #3b82f6; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold; }
            .tracking-button { background: #1e40af; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold; margin: 10px 0; }
            .order-number { background: white; padding: 15px; border-radius: 5px; font-family: monospace; font-size: 18px; font-weight: bold; color: #1e40af; text-align: center; margin: 10px 0; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>Order Confirmed! </h1>
                <p>Thank you for shopping with Cynosure Market</p>
            </div>
            <div class="content">
                <p>Hello ' . $order_data['customer_name'] . ',</p>
                <p>Your order has been successfully placed and is being processed. We\'re excited to get your items ready for you!</p>
                
                <!-- Enhanced Tracking Section -->
                <div class="tracking-section">
                    <h3 style="color: #1e40af; margin-top: 0;"> Track Your Order</h3>
                    <p style="color: #374151; margin-bottom: 15px;">
                        You can track your order anytime using your order number:
                    </p>
                    <div class="order-number">
                        ' . $order_data['order_number'] . '
                    </div>
                    <p style="text-align: center; margin: 20px 0;">
                        <a href="' . $tracking_url . '" class="tracking-button">
                             Track Your Order Status
                        </a>
                    </p>
                    <p style="color: #6b7280; font-size: 14px; text-align: center;">
                        Or copy this link: <br>
                        <a href="' . $tracking_url . '" style="color: #3b82f6; word-break: break-all;">' . $tracking_url . '</a>
                    </p>
                </div>
                
                <div class="order-details">
                    <h3>Order Summary</h3>
                    <p><strong>Order Number:</strong> ' . $order_data['order_number'] . '</p>
                    <p><strong>Order Date:</strong> ' . $order_data['order_date'] . '</p>
                    <p><strong>Total Amount:</strong> KES ' . number_format($order_data['total_amount'], 2) . '</p>
                     
                    <h4 style="margin-top: 20px;">Items Ordered:</h4>
                    ' . $order_data['items_html'] . '
                </div>
                
                <div style="background: #f0fdf4; padding: 15px; border-radius: 5px; margin: 20px 0;">
                    <h4 style="color: #065f46; margin-top: 0;"> What\'s Next?</h4>
                    <p style="color: #065f46; margin: 5px 0;">1. We\'ll prepare your order</p>
                    <p style="color: #065f46; margin: 5px 0;">2. You\'ll receive shipping updates</p>
                    <p style="color: #065f46; margin: 5px 0;">3. Track delivery progress using the link above</p>
                </div>
                
                <p style="text-align: center;">
                    <a href="' . SITE_URL . '/products.php" class="button">
                        Continue Shopping
                    </a>
                </p>
            </div>
            <div class="footer">
                <p>&copy; ' . date('Y') . ' Cynosure Market. All rights reserved.</p>
                <p>Need help? Contact us at <a href="mailto:support@cynosuremarket.com" style="color: #3b82f6;">support@cynosuremarket.com</a></p>
            </div>
        </div>
    </body>
    </html>
    ';
    }

    // Also update the plain text version in email-config.php:

    private function generatePlainTextOrderConfirmation($order_data)
    {
        $tracking_url = SHOP_URL . '/track-order.php?tracking_id=' . $order_data['order_number'];

        return "
            ORDER CONFIRMATION - Cynosure Market

            Hello " . $order_data['customer_name'] . ",

            Your order has been successfully placed and is being processed.

             TRACK YOUR ORDER
            Order Number: " . $order_data['order_number'] . "
            Track your order here: " . $tracking_url . "

            ORDER SUMMARY:
            - Order Number: " . $order_data['order_number'] . "
            - Order Date: " . $order_data['order_date'] . "
            - Total Amount: KES " . number_format($order_data['total_amount'], 2) . "
 
            WHAT'S NEXT?
            1. We'll prepare your order
            2. You'll receive shipping updates  
            3. Track delivery progress using the link above

            Thank you for shopping with Cynosure Market!

            Need help? Contact us at support@cynosuremarket.com

            © " . date('Y') . " Cynosure Market. All rights reserved.
        ";
    }

    private function generateWelcomeEmail($user_name)
    {
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); color: white; padding: 20px; text-align: center; }
                .content { background: #f9f9f9; padding: 20px; }
                .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>Welcome to Cynosure Market!</h1>
                </div>
                <div class="content">
                    <p>Hello ' . $user_name . ',</p>
                    <p>Welcome to Cynosure Market! We are excited to have you as part of our community.</p>
                    <p>With your new account, you can:</p>
                    <ul>
                        <li>Shop from our wide range of products</li>
                        <li>Track your orders in real-time</li>
                        <li>Save your shipping preferences</li>
                        <li>Receive exclusive offers and discounts</li>
                    </ul>
                    <p>Start shopping now and discover amazing products at great prices!</p>
                    <p>
                        <a href="' . SITE_URL . '/products.php" style="background: #3b82f6; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;">
                            Start Shopping
                        </a>
                    </p>
                </div>
                <div class="footer">
                    <p>&copy; ' . date('Y') . ' Cynosure Market. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ';
    }

    private function generatePasswordResetEmail($user_name, $reset_link)
    {
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); color: white; padding: 20px; text-align: center; }
                .content { background: #f9f9f9; padding: 20px; }
                .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
                .button { background: #3b82f6; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>Password Reset</h1>
                </div>
                <div class="content">
                    <p>Hello ' . $user_name . ',</p>
                    <p>We received a request to reset your password for your Cynosure Market account.</p>
                    <p>Click the button below to reset your password:</p>
                    <p>
                        <a href="' . $reset_link . '" class="button">
                            Reset Password
                        </a>
                    </p>
                    <p>This link will expire in 1 hour for security reasons.</p>
                    <p>If you didn\'t request a password reset, please ignore this email.</p>
                </div>
                <div class="footer">
                    <p>&copy; ' . date('Y') . ' Cynosure Market. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ';
    }
    // Add this method to your EmailService class in email-config.php:

    public function sendOrderStatusUpdate($order_data, $customer_email, $customer_name, $new_status)
    {
        try {
            $this->mail->clearAddresses();
            $this->mail->addAddress($customer_email, $customer_name);
            $this->mail->Subject = 'Order Update - ' . $order_data['order_number'];

            $email_content = $this->generateOrderStatusUpdateEmail($order_data, $new_status);
            $this->mail->Body = $email_content;
            $this->mail->AltBody = $this->generatePlainTextOrderStatusUpdate($order_data, $new_status);

            return $this->mail->send();
        } catch (Exception $e) {
            error_log("Order status email failed: " . $this->mail->ErrorInfo);
            return false;
        }
    }

    private function generateOrderStatusUpdateEmail($order_data, $new_status)
    {
        $status_messages = [
            'confirmed' => ['icon' => '<span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#1d4ed8;"></span>', 'title' => 'Order Confirmed', 'message' => 'Your order has been confirmed and is being processed.'],
            'processing' => ['icon' => '<span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#b45309;"></span>', 'title' => 'Order Processing', 'message' => 'We\'re preparing your items for shipment.'],
            'shipped' => ['icon' => '<span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#4f46e5;"></span>', 'title' => 'Order Shipped', 'message' => 'Your order has been shipped and is on its way!'],
            'delivered' => ['icon' => '<span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#047857;"></span>', 'title' => 'Order Delivered', 'message' => 'Your order has been delivered successfully.']
        ];

        $status_info = $status_messages[$new_status] ?? ['icon' => '<span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#475569;"></span>', 'title' => 'Order Updated', 'message' => 'Your order status has been updated.'];

        $tracking_url = SHOP_URL . '/track-order.php?tracking_id=' . $order_data['order_number'];

        return '
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); color: white; padding: 20px; text-align: center; }
            .status-update { background: #f0f9ff; padding: 20px; margin: 20px 0; border-radius: 5px; border-left: 4px solid #3b82f6; }
            .button { background: #3b82f6; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>' . $status_info['icon'] . ' ' . $status_info['title'] . '</h1>
            </div>
            <div class="content">
                <p>Hello ' . $order_data['customer_name'] . ',</p>
                
                <div class="status-update">
                    <h3 style="color: #1e40af; margin-top: 0;">' . $status_info['message'] . '</h3>
                    <p><strong>Order Number:</strong> ' . $order_data['order_number'] . '</p>
                    <p><strong>New Status:</strong> ' . ucfirst($new_status) . '</p>
                    <p><strong>Update Time:</strong> ' . date('F j, Y g:i A') . '</p>
                </div>
                
                <p style="text-align: center;">
                    <a href="' . $tracking_url . '" class="button">
                        Track Your Order
                    </a>
                </p>
                
                <p>You can track your order anytime using the link above.</p>
            </div>
            <div class="footer">
                <p>&copy; ' . date('Y') . ' Cynosure Market. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ';
    }
    // Add this method to your EmailService class in email-config.php:

    private function generatePlainTextOrderStatusUpdate($order_data, $new_status)
    {
        $status_messages = [
            'confirmed' => ['title' => 'Order Confirmed', 'message' => 'Your order has been confirmed and is being processed.'],
            'processing' => ['title' => 'Order Processing', 'message' => 'We\'re preparing your items for shipment.'],
            'shipped' => ['title' => 'Order Shipped', 'message' => 'Your order has been shipped and is on its way!'],
            'delivered' => ['title' => 'Order Delivered', 'message' => 'Your order has been delivered successfully.']
        ];

        $status_info = $status_messages[$new_status] ?? ['title' => 'Order Updated', 'message' => 'Your order status has been updated.'];

        $tracking_url = SHOP_URL . '/track-order.php?tracking_id=' . $order_data['order_number'];

        return "
ORDER STATUS UPDATE - Cynosure Market

Hello " . $order_data['customer_name'] . ",

" . $status_info['title'] . "
" . $status_info['message'] . "

Order Details:
- Order Number: " . $order_data['order_number'] . "
- New Status: " . ucfirst($new_status) . "
- Update Time: " . date('F j, Y g:i A') . "

Track your order: " . $tracking_url . "

Thank you for shopping with Cynosure Market!
    ";
    }
}
