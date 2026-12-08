# School Admin backend modules

The school backend is exposed under `/api/v1/schools/{school}`. Requests require the Laravel `auth` middleware and the authenticated user must belong to the route school, unless the user has the `super_admin` role.

## Modules

| Module | Endpoints |
| --- | --- |
| Students | `GET/POST students`, `GET/PUT/DELETE students/{student}` |
| Admissions | `GET/POST admission-enquiries`, `GET/PUT/DELETE admission-enquiries/{enquiry}`, `GET/POST admission-applications`, `GET/PUT admission-applications/{application}`, `POST admission-applications/{application}/decision` |
| Academics | `GET academic/years`, `GET academic/terms`, `GET/POST academic/classes`, `GET academic/sections`, `GET/POST academic/subjects`, `GET/POST academic/allocations` |
| Attendance | `GET/POST attendance`, `POST attendance/{attendance}/submit`, `POST attendance/{attendance}/approve`, `DELETE attendance/{attendance}` |
| Finance | `GET/POST fee-invoices`, `GET/PUT fee-invoices/{invoice}`, `POST fee-invoices/{invoice}/payments` |
| Reports | `GET reports`, `GET reports/{category}` with date, academic year, branch, class and section filters |
| Settings | `GET settings`, `PUT settings` with an allowlisted settings key set |

All list endpoints support bounded pagination where applicable. Tenant filters are applied through the school relationship, financial writes use transactions, and mutations create audit log entries.
