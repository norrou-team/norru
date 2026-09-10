# Kimrah Loyalty and Coupons System

## Overview
The Kimrah Loyalty and Coupons System is designed to enhance customer engagement and retention through a robust loyalty program and coupon management system. This project aims to provide a seamless experience for users, allowing them to earn loyalty points, redeem rewards, and apply coupons during the checkout process.

## Features
- **Loyalty Programs**: Customers can earn points for every purchase, which can be redeemed for rewards.
- **Coupons**: Users can apply various types of coupons (percentage, fixed amount, free shipping) to their orders.
- **Multi-Store Support**: The system supports multiple stores, each with its unique loyalty programs and coupon offerings.
- **User Notifications**: Customers receive notifications regarding their loyalty points, coupon availability, and tier upgrades.

## Project Structure
- **src/public**: Contains the entry point and public-facing files.
- **src/app**: Contains controllers, models, services, and helpers for the application logic.
- **sql**: Contains SQL scripts for database schema and initial data seeding.
- **migrations**: Contains migration files for database structure changes.
- **scripts**: Contains scripts for generating coupon codes and seeding data.
- **tests**: Contains unit and integration tests for the application.
- **docs**: Contains additional documentation related to the loyalty and coupon system.

## Installation
1. Clone the repository:
   ```
   git clone <repository-url>
   ```
2. Navigate to the project directory:
   ```
   cd kimrah-loyalty-coupons-system
   ```
3. Install dependencies using Composer:
   ```
   composer install
   ```
4. Set up the database by running the SQL scripts located in the `sql` directory.
5. Configure your environment variables in the `.env` file.

## Usage
- Access the application through the `index.php` file.
- Use the checkout page to test the loyalty and coupon functionalities.
- Explore the admin features to manage coupons and loyalty programs.

## Contributing
Contributions are welcome! Please submit a pull request or open an issue for any enhancements or bug fixes.

## License
This project is licensed under the MIT License. See the LICENSE file for details.