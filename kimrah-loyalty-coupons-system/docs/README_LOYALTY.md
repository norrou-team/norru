# KIMRAH Loyalty and Coupon System

## Overview

The KIMRAH Loyalty and Coupon System is designed to enhance customer engagement and retention through a robust loyalty program and flexible coupon management. This system allows stores to implement their unique loyalty programs while providing customers with various ways to earn and redeem rewards.

## Features

- **Multi-store Support**: Each store can have its own loyalty program and coupon offerings, allowing for tailored marketing strategies.
- **Loyalty Points**: Customers earn points for every dollar spent, which can be redeemed for discounts, free products, or other rewards.
- **Coupons**: Stores can create various types of coupons, including percentage discounts, fixed amount discounts, free shipping, and more.
- **Tiered Loyalty Levels**: Customers can progress through different loyalty tiers (e.g., Bronze, Silver, Gold, Platinum) based on their points balance, unlocking additional benefits at each level.
- **Transaction History**: All loyalty transactions and coupon usages are recorded for transparency and tracking.

## Database Schema

The system utilizes a relational database with the following key tables:

- **tbl_loyalty_programs**: Defines loyalty programs for each store.
- **tbl_loyalty_points**: Tracks points earned and spent by customers.
- **tbl_loyalty_transactions**: Records all transactions related to loyalty points.
- **tbl_coupons**: Stores coupon details, including types and restrictions.
- **tbl_coupon_usage**: Tracks the usage of coupons by customers.
- **tbl_loyalty_tiers**: Defines different loyalty tiers and their benefits.
- **tbl_loyalty_rewards**: Lists rewards available for redemption using loyalty points.

## Getting Started

1. **Installation**: Clone the repository and set up the database using the provided SQL schema.
2. **Configuration**: Update the `.env` file with your database credentials and other environment settings.
3. **Seeding Data**: Run the `seed_loyalty_data.php` script to populate initial data for loyalty programs and coupons.
4. **Accessing the System**: Navigate to `src/public/index.php` to access the application.

## Usage

- Customers can view their loyalty points and available coupons during the checkout process.
- Store owners can manage their loyalty programs and coupons through the admin interface (to be developed).
- Notifications will be sent to customers regarding points earned, tier upgrades, and available coupons.

## Contributing

Contributions are welcome! Please submit a pull request or open an issue for any enhancements or bug fixes.

## License

This project is licensed under the MIT License. See the LICENSE file for details.