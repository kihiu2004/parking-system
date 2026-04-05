<?php
require_once 'config.php';

$conn = getDB();

$totalSlots = $conn->query("SELECT COUNT(*) as total FROM parking_slots")->fetch_assoc()['total'];
$availableSlots = $conn->query("SELECT COUNT(*) as available FROM parking_slots WHERE status = 'available'")->fetch_assoc()['available'];
$occupiedSlots = $conn->query("SELECT COUNT(*) as occupied FROM parking_slots WHERE status = 'occupied'")->fetch_assoc()['occupied'];

$parkedVehicles = $conn->query("
    SELECT vr.*, ps.slot_number 
    FROM vehicle_records vr 
    JOIN parking_slots ps ON vr.slot_id = ps.id 
    WHERE vr.status = 'parked' 
    ORDER BY vr.entry_time DESC
");

$recentRecords = $conn->query("
    SELECT vr.*, ps.slot_number 
    FROM vehicle_records vr 
    JOIN parking_slots ps ON vr.slot_id = ps.id 
    ORDER BY vr.created_at DESC 
    LIMIT 10
");

$slots = $conn->query("SELECT * FROM parking_slots ORDER BY slot_number");
$slotsData = $slots->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Car Parking Management System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <div class="logo">
                <div class="logo-icon">P</div>
                <h1>Car Parking System</h1>
            </div>
            <div class="nav-links">
                <a href="index.php" class="btn btn-primary">Dashboard</a>
                <a href="entry.php" class="btn btn-success">Vehicle Entry</a>
                <a href="exit.php" class="btn btn-danger">Vehicle Exit</a>
                <a href="search.php" class="btn btn-dark">Search</a>
            </div>
        </header>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Slots</h3>
                <div class="value"><?php echo $totalSlots; ?></div>
            </div>
            <div class="stat-card available">
                <h3>Available Slots</h3>
                <div class="value"><?php echo $availableSlots; ?></div>
            </div>
            <div class="stat-card occupied">
                <h3>Occupied Slots</h3>
                <div class="value"><?php echo $occupiedSlots; ?></div>
            </div>
            <div class="stat-card">
                <h3>Current Vehicles</h3>
                <div class="value"><?php echo $parkedVehicles->num_rows; ?></div>
            </div>
        </div>

        <div class="content-card">
            <h2>Parking Slots</h2>
            <div class="slot-legend">
                <div class="legend-item">
                    <div class="legend-color car"></div>
                    <span>Car Slot</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color bike"></div>
                    <span>Bike Slot</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color truck"></div>
                    <span>Truck Slot</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color available"></div>
                    <span>Available</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color occupied"></div>
                    <span>Occupied</span>
                </div>
            </div>
            <div class="slots-grid">
                <?php foreach ($slotsData as $slot): ?>
                    <div class="slot <?php echo $slot['slot_type']; ?> <?php echo $slot['status']; ?>" 
                         data-type="<?php echo $slot['slot_type']; ?>" 
                         data-status="<?php echo $slot['status']; ?>">
                        <div class="slot-number"><?php echo $slot['slot_number']; ?></div>
                        <div class="slot-status"><?php echo $slot['status']; ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="content-card">
            <h2>Currently Parked Vehicles</h2>
            <?php if ($parkedVehicles->num_rows > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Ticket #</th>
                                <th>Plate Number</th>
                                <th>Vehicle Type</th>
                                <th>Slot</th>
                                <th>Entry Time</th>
                                <th>Duration</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($vehicle = $parkedVehicles->fetch_assoc()): 
                                $entryTime = new DateTime($vehicle['entry_time']);
                                $now = new DateTime();
                                $duration = $entryTime->diff($now);
                                $durationStr = $duration->h . 'h ' . $duration->i . 'm';
                            ?>
                                <tr>
                                    <td><strong><?php echo $vehicle['ticket_number']; ?></strong></td>
                                    <td><?php echo $vehicle['plate_number']; ?></td>
                                    <td><?php echo ucfirst($vehicle['vehicle_type']); ?></td>
                                    <td><?php echo $vehicle['slot_number']; ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($vehicle['entry_time'])); ?></td>
                                    <td><?php echo $durationStr; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">🚗</div>
                    <p>No vehicles currently parked.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="content-card">
            <h2>Recent Activity</h2>
            <?php if ($recentRecords->num_rows > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Ticket #</th>
                                <th>Plate Number</th>
                                <th>Slot</th>
                                <th>Entry Time</th>
                                <th>Exit Time</th>
                                <th>Fee</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($record = $recentRecords->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo $record['ticket_number']; ?></strong></td>
                                    <td><?php echo $record['plate_number']; ?></td>
                                    <td><?php echo $record['slot_number']; ?></td>
                                    <td><?php echo date('M d, H:i', strtotime($record['entry_time'])); ?></td>
                                    <td><?php echo $record['exit_time'] ? date('M d, H:i', strtotime($record['exit_time'])) : '-'; ?></td>
                                    <td><?php echo $record['fee'] > 0 ? formatCurrency($record['fee']) : '-'; ?></td>
                                    <td><span class="badge badge-<?php echo $record['status']; ?>"><?php echo $record['status']; ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📋</div>
                    <p>No recent activity.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="modal" id="modal">
        <div class="modal-content" id="modalContent">
            <span class="close-btn" id="closeModal">&times;</span>
        </div>
    </div>

    <script src="js/app.js"></script>
</body>
</html>
