```mermaid
classDiagram
direction LR

class Employee {
  +id: number
  +hotel_id: number
  +name: string
  +email: string
  +department: string
  +password: string
  +createTicket()
  +sendMessage()
  +viewTicketStatus()
}

class ITSupport {
  +id: number
  +hotel_id: number
  +name: string
  +email: string
  +department: string
  +password: string
  +handleTicket()
  +updateTicketStatus()
  +manageInventory()
  +useSparepart()
}

class ITManager {
  +id: number
  +name: string
  +email: string
  +password: string
  +manageAccount()
  +manageHotel()
  +viewReport()
  +monitorTicket()
}

class Hotel {
  +id: number
  +name: string
  +address: string
  +create()
  +update()
  +delete()
}

class Ticket {
  +id: number
  +employee_id: number
  +assigned_support_id: number
  +hotel_id: number
  +report: text
  +status: string
  +reported_at: datetime
  +resolved_at: datetime
  +assignSupport()
  +updateStatus()
  +markCompleted()
}

class TicketMessage {
  +id: number
  +ticket_id: number
  +message: text
  +created_at: datetime
  +send()
}

class TicketSparepartUsage {
  +id: number
  +ticket_id: number
  +sparepart_id: number
  +support_id: number
  +quantity: number
  +stock_before: number
  +stock_after: number
  +created_at: datetime
  +recordUsage()
}

class Sparepart {
  +id: number
  +hotel_id: number
  +name: string
  +unit: string
  +stock: number
  +increaseStock()
  +decreaseStock()
  +validateStock()
}

class SparepartHistory {
  +id: number
  +sparepart_id: number
  +support_id: number
  +type: string
  +quantity: number
  +description: string
  +created_at: datetime
  +recordHistory()
}

class DeviceInventory {
  +id: number
  +hotel_id: number
  +device_type: string
  +staff: string
  +department: string
  +status: string
  +create()
  +updateStatus()
}

class AccessPoint {
  +id: number
  +hotel_id: number
  +name: string
  +location: string
  +ip_address: string
  +status: string
  +create()
  +update()
}

class MaintenanceRecord {
  +id: number
  +hotel_id: number
  +support_id: number
  +maintenance_date: date
  +description: text
  +create()
  +update()
}

class DailyReport {
  +id: number
  +hotel_id: number
  +support_id: number
  +work_date: date
  +activity: string
  +description: text
  +generateReport()
}

ITManager "1" --> "*" Hotel : mengelola
Hotel "1" --> "*" Employee : memiliki
Hotel "1" --> "*" ITSupport : menempatkan

Employee "1" --> "*" Ticket : membuat
ITSupport "0..1" --> "*" Ticket : menangani
ITManager "1" --> "*" Ticket : memantau
Hotel "1" --> "*" Ticket : lokasi laporan

Ticket "1" *-- "*" TicketMessage : memiliki chat
Employee "1" --> "*" TicketMessage : mengirim
ITSupport "1" --> "*" TicketMessage : membalas

Ticket "1" *-- "*" TicketSparepartUsage : menggunakan
Sparepart "1" --> "*" TicketSparepartUsage : digunakan
ITSupport "1" --> "*" TicketSparepartUsage : mencatat

Hotel "1" --> "*" Sparepart : menyimpan
Sparepart "1" *-- "*" SparepartHistory : memiliki riwayat
ITSupport "1" --> "*" SparepartHistory : mencatat

Hotel "1" --> "*" DeviceInventory : memiliki
Hotel "1" --> "*" AccessPoint : memiliki
Hotel "1" --> "*" MaintenanceRecord : memiliki
ITSupport "1" --> "*" MaintenanceRecord : mengerjakan

Hotel "1" --> "*" DailyReport : memiliki
ITSupport "1" --> "*" DailyReport : membuat
ITManager "1" --> "*" DailyReport : memantau
```
