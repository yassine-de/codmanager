# Task Log - Add Profit Per Unit Column to Products Table

## Objective
Add a new "Profit per unit" column to the products table in the admin dashboard, displaying the profit_per_unit value from the API.

## Current Analysis
- **Affected Components**: 
  - `src/views/admin/dashboard/tabs/products/ProductsRow.vue`
  - `src/views/admin/dashboard/tabs/products/ProductsRowSummary.vue`
  - `src/views/admin/dashboard/tabs/products/ProductsTable.vue`
- **API Response**: Contains `profit_per_unit` field in both individual product data and summary data
- **Column Position**: Added between "Profit per order" and "Total profit" columns

## Table Structure (15 columns total)
1. Product name
2. Total orders
3. Total confirmed orders (with confirmation rate)
4. Total delivered orders (with delivery rate)
5. Total delivered quantity
6. Total turnover (USD)
7. Total delivered product cost
8. Shipping cost (USD)
9. Total spend (ads)
10. Total delivered orders * 1
11. Cost per order
12. Profit per order
13. **NEW** Profit per unit
14. Total profit
15. Actions

## Tasks Completed ✅

### 1. Complete ProductsRowSummary.vue Component ✅
- [x] Add necessary imports and composables (formatNumber, getValueInUSD, exchange injection)
- [x] Add calculation functions for derived values (cost per order, confirmation rate, delivery rate)
- [x] Fill in all 14 table columns with appropriate summary data
- [x] Use consistent styling and conditional formatting

### 2. Add Profit Per Unit Column to ProductsRowSummary.vue ✅
- [x] Add new table column specifically for 'Profit per unit'
- [x] Position between profit per order and total profit columns
- [x] Apply appropriate styling and conditional formatting
- [x] Display `props.summary.profit_per_unit` from API

### 3. Add Profit Per Unit Column to ProductsRow.vue ✅
- [x] Add new table column for 'Profit per unit' in ProductsRow.vue
- [x] Position between profit per order and total profit columns
- [x] Apply same styling and conditional formatting as other profit columns
- [x] Display `item.profit_per_unit` from API
- [x] Update colspan attribute from 14 to 15 for expandable row

### 4. Update ProductsTable.vue Header ✅
- [x] Add new column definition for 'profit_per_unit'
- [x] Use existing translation key 'pages.dashboard.kpis.profit-per-unit'
- [x] Apply consistent styling and make it sortable

## Implementation Details

### Column Styling
- **Default Color**: `tw-text-emerald-500` (green)
- **Negative Values**: `tw-text-rose-500 tw-bg-rose-100` (red text with light red background)
- **Conditional Styling**: Applied using `:class` binding for negative profit values

### Translation Keys
- **English**: "Profit Per Unit" 
- **Arabic**: "الربح لكل وحدة"
- **Key**: `pages.dashboard.kpis.profit-per-unit`

### Data Source
- **Individual Products**: `item.profit_per_unit` from API
- **Summary Row**: `props.summary.profit_per_unit` from API
- **No Calculation Required**: Values come directly from backend API

## Files Modified
1. `src/views/admin/dashboard/tabs/products/ProductsRowSummary.vue`
2. `src/views/admin/dashboard/tabs/products/ProductsRow.vue`
3. `src/views/admin/dashboard/tabs/products/ProductsTable.vue`

## Result
Successfully added a new "Profit per unit" column to the products table that displays the profit per unit value from the API with proper formatting and conditional styling for negative values. The column is positioned logically between profit per order and total profit, maintaining consistency with the existing UI patterns. 