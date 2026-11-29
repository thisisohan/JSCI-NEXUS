# JSCI NEXUS

**Garment production tracking from order to shipment**

I built JSCI NEXUS for **JS Cotton International**. Its production teams use it daily to plan orders, record work by department, confirm transfers, and see what still needs to happen before shipment.

[Case study](#case-study) · [Production overview](#production-overview) · [Order workflow](#order-workflow) · [Materials](#materials-and-outside-processing) · [Team settings and notices](#team-settings-and-notices) · [Built with](#built-with) · [Demo source code](#demo-source-code)

## Case study

Cutting can finish a batch while the next department is still waiting for it. I built JSCI NEXUS so a supervisor can see both stages from the same order.

1. **Plan the order.** In the demo, the team plans 23,328 garments, broken down by size, and sets deadlines for each department and for shipment. [Order planning screen](assets/screenshots/order-planning.png)
2. **Hand off a batch.** Cutting records the pieces it produces and sends a batch to Input. The transfer stays pending while Input checks the quantities by size. If Input accepts the batch, the system records who confirmed it and when. [Incoming transfer screen](assets/screenshots/incoming-transfer.png)
3. **Find what’s still due.** The supervisor compares what each department has produced, sent, and received. If Cutting is behind, the supervisor opens its target report to see which garment sizes still need work. [Department overview](#department-overview) · [Department targets](#department-targets)

## Production overview

### Factory dashboard

<a href="assets/screenshots/reports-dashboard.png"><img src="assets/screenshots/reports-dashboard.png" alt="Factory dashboard with production totals, order progress, department targets, and outside processing" width="100%"></a>

See production and shipment totals at a glance, then select an order to check its progress and deadline. Click any screenshot to open the full-resolution image.

### Department overview

Supervisors can open an order and see how much each department has produced, sent, or still has on hand. The report also shows rejects and outstanding quantities.

<a href="assets/screenshots/report-department-overview.png"><img src="assets/screenshots/report-department-overview.png" alt="Department overview comparing targets, production, stock, and transfers for a sample garment order" width="100%"></a>

*The department and materials reports use sample figures and fictional buyer and supplier names.*

## Order workflow

| Stage | What happens |
| --- | --- |
| **Plan** | Enter the required quantity by garment size, then set department deadlines and the shipment deadline. |
| **Record production** | Cutting records the fabric it used in kilograms and the pieces it cut in each size. |
| **Hand off a batch** | A transfer from Cutting to Input stays pending while the receiving team checks quantities. The app records who confirmed the transfer and when. |
| **Review progress** | A supervisor compares department targets with what was produced and sent, then opens the detailed report to check what is still due by size. |
| **Close the order** | Record what actually shipped and see how it compares with the ordered quantities. |

| Order planning | Order completion |
| --- | --- |
| <a href="assets/screenshots/order-planning.png"><img src="assets/screenshots/order-planning.png" alt="Order planning screen showing required quantities by size and department deadlines" width="100%"></a> | <a href="assets/screenshots/order-completion.png"><img src="assets/screenshots/order-completion.png" alt="Order completion form comparing required and actual shipped quantities" width="100%"></a> |
| Set quantities by size and due dates. | Compare the final shipped quantities with the order. |

### Production and transfers

These earlier screens show how teams record work and confirm handoffs on a demo order.

| Cutting entry | Incoming transfer |
| --- | --- |
| <a href="assets/screenshots/cutting-entry.png"><img src="assets/screenshots/cutting-entry.png" alt="Cutting entry screen for fabric used in kilograms and output by garment size" width="100%"></a> | <a href="assets/screenshots/incoming-transfer.png"><img src="assets/screenshots/incoming-transfer.png" alt="Incoming transfer dialog with quantities by size and options to accept or decline" width="100%"></a> |
| Record the fabric used and the number of pieces cut in each size. | Review sizes and quantities before accepting or declining a batch. |

### Transaction history

Find production entries, rejects, and transfers by date, department, or type. Status labels show what is pending and what has been confirmed.

<a href="assets/screenshots/transactions.png"><img src="assets/screenshots/transactions.png" alt="Transaction history with filters and pending and confirmed status labels" width="100%"></a>

### Department targets

Open a department to see which sizes still need work. In Cutting, the report shows both pieces by size and fabric used by weight.

<a href="assets/screenshots/report-department-target.png"><img src="assets/screenshots/report-department-target.png" alt="Cutting report showing target, production, and remaining quantities by size and fabric use in kilograms" width="100%"></a>

## Materials and outside processing

| Yarn and knitting | Outside processing |
| --- | --- |
| <a href="assets/screenshots/report-yarn-knitting.png"><img src="assets/screenshots/report-yarn-knitting.png" alt="Yarn stock and fabric output for example in-house and outside knitting work" width="100%"></a> | <a href="assets/screenshots/report-external-activities.png"><img src="assets/screenshots/report-external-activities.png" alt="Outside processing report comparing sent, received, lost, and due quantities for sample suppliers" width="100%"></a> |
| Check yarn stock, fabric output, and process loss. | See what went out for processing, what came back, and what is still due. |

## Team settings and notices

| Department settings | Access management |
| --- | --- |
| <a href="assets/screenshots/department-settings.png"><img src="assets/screenshots/department-settings.png" alt="Department settings showing allowed transaction types and transfer destinations" width="100%"></a> | <a href="assets/screenshots/access-management.png"><img src="assets/screenshots/access-management.png" alt="Access settings for orders, transactions, and department-level production entry" width="100%"></a> |
| Choose what a department can record and where it can send work. | Set which actions a user can take in each department. |

### Internal notices

Post a notice for staff and choose when it expires.

<a href="assets/screenshots/internal-notices.png"><img src="assets/screenshots/internal-notices.png" alt="Internal notice form with placement and expiry controls" width="680"></a>

## What teams can manage

| Area | In daily use |
| --- | --- |
| **Orders and departments** | Follow order deadlines, department targets, production quantities, and transfers. |
| **Stock and outside work** | Check yarn and accessory stock and follow material sent out for dyeing or embroidery. |
| **Permissions and history** | Set access by department, line, and action. Review activity and share notices with staff. |

## Built with

JSCI NEXUS uses a custom WordPress plugin and theme, PHP and MySQL on the server, and JavaScript, HTML, and CSS in the browser. Its screens use the WordPress REST API.

Each transfer is linked to an order, with separate quantities for each garment size. The receiving queue, transaction history, and department reports use those same records.

<a name="example-source-files"></a>

## Demo source code

These files come from the JSCI NEXUS theme and plugin. They show the screens people use and the code behind the workflow. The full application and its dependencies are kept private.

### Theme templates

| File | What it shows |
| --- | --- |
| [Order entry](demo%20source%20code/theme/order%20entry.php) | The order form, size breakdowns, department deadlines, and shipment closeout. |
| [Production entry](demo%20source%20code/theme/Production%20Entry.php) | The forms for recording fabric in kilograms and garment quantities by size. |
| [Transactions](demo%20source%20code/theme/Transactions.php) | The screen for finding and reviewing recorded production movements. |
| [Incoming transfer](demo%20source%20code/theme/transfer-modal-template.php) | The confirmation screen where the receiving team reviews the batch before accepting or declining it. |
| [Reports dashboard](demo%20source%20code/theme/report-dashboard.php) | The main reports screen, with factory totals, order progress, and links to detailed reports. |
| [Department overview](demo%20source%20code/theme/single-reports/department-overall-status.php) | The report that compares department targets, production, stock, and pending transfers for an order. |

### Plugin workflows

| File | What it shows |
| --- | --- |
| [Order controller](demo%20source%20code/plugin/class-rest-orders-controller.php) | Creates and updates orders, records size quantities and department deadlines, and compares planned and shipped quantities at completion. |
| [Production transactions controller](demo%20source%20code/plugin/class-rest-transactions-controller.php) | Records production movements and handles the receiving department’s confirmation or decline of a transfer. |
| [Department targets](demo%20source%20code/plugin/class-department-target-status.php) | Calculates progress by size or weight and records whether targets were met by the deadline. |
| [Stock ledger](demo%20source%20code/plugin/class-stock-ledger.php) | Calculates available stock before and after production from recorded movements. |
| [Transaction numbering](demo%20source%20code/plugin/class-sequence.php) | Uses a database lock to allocate the next transaction number when requests overlap. |

<details>
<summary>Supporting plugin files</summary>

| File | What it shows |
| --- | --- |
| [Plugin entry file](demo%20source%20code/plugin/app-nexus.php) | Plugin metadata, component loading, and how App Nexus starts in WordPress. |
| [Date and time helpers](demo%20source%20code/plugin/class-date-time.php) | Keeps dates and timestamps consistent across the app and its database. |
| [Browser date formatting](demo%20source%20code/plugin/assets/js/date-time.js) | Formats dates and times consistently in the interface. |

The plugin entry file retains its original license notice. [GPL version 2 text](demo%20source%20code/plugin/COPYING)

</details>

## About this repository

This is the public showcase for an internal application used by JS Cotton International. It includes screenshots and selected source files for review.

Built and maintained by **Sohan (Md. Sohanur Rahaman Khan)** for JS Cotton International. [GitHub profile](https://github.com/thisisohan) · [LinkedIn](https://linkedin.com/in/thisissohan/)
