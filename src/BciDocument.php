<?php
declare(strict_types=1);
namespace App;

/** Editable BCI document snapshots and the PDF rendered from that exact snapshot. */
final class BciDocument
{
    public static function schema(): void
    {
        Database::connection()->exec('CREATE TABLE IF NOT EXISTS bci_documents (
            document_set_id INT UNSIGNED PRIMARY KEY,
            version INT UNSIGNED NOT NULL DEFAULT 1,
            payload LONGTEXT NOT NULL,
            pdf LONGBLOB NOT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (document_set_id) REFERENCES document_sets(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    public static function load(int $id): ?array
    {
        self::schema();
        $stmt = Database::connection()->prepare('SELECT payload FROM bci_documents WHERE document_set_id = ?');
        $stmt->execute([$id]);
        $payload = $stmt->fetchColumn();
        return $payload ? json_decode($payload, true, 512, JSON_THROW_ON_ERROR) : null;
    }

    public static function pdf(int $id): ?string
    {
        self::schema();
        $stmt = Database::connection()->prepare('SELECT pdf FROM bci_documents WHERE document_set_id = ?');
        $stmt->execute([$id]);
        return $stmt->fetchColumn() ?: null;
    }

    public static function fields(string $type): array
    {
        $invoice = ['currency'=>'Currency', 'validity_date'=>'Validity date', 'country_origin'=>'Country of origin', 'country_destination'=>'Destination', 'port_loading'=>'Port of loading', 'port_discharge'=>'Port of discharge', 'incoterms'=>'Incoterms', 'shipping_marks'=>'Shipping marks', 'bank_details'=>'Bank details', 'freight'=>'Freight', 'discount'=>'Discount', 'insurance'=>'Insurance'];
        return match ($type) {
            'draft', 'proforma' => $invoice,
            'commercial' => array_diff_key($invoice, ['validity_date'=>true]) + ['lc_no'=>'LC number','lc_date'=>'LC date','vessel_flight'=>'Vessel / flight','bl_awb_no'=>'B/L or AWB number'],
            'packing' => ['invoice_ref'=>'Invoice reference','container_no'=>'Container number','seal_no'=>'Seal number','shipping_marks'=>'Shipping marks','total_packages'=>'Total packages','total_gross_kg'=>'Total gross weight (kg)','total_net_kg'=>'Total net weight (kg)','total_cbm'=>'Total volume (CBM)'],
            'contract' => ['currency'=>'Currency','port_loading'=>'Port of loading','port_discharge'=>'Port of discharge','shipment_period'=>'Shipment period','inspection_terms'=>'Inspection terms','force_majeure'=>'Force majeure','arbitration'=>'Arbitration / jurisdiction','governing_law'=>'Governing law','special_conditions'=>'Special conditions'],
            'gate_pass' => ['container_no'=>'Container number','cargo_description'=>'Cargo description','destination'=>'Destination','vehicle_no'=>'Vehicle number','driver_name'=>'Driver name','driver_nic'=>'Driver CNIC','driver_mobile'=>'Driver mobile','authorization_note'=>'Authorization note'],
            default => [],
        };
    }

    public static function commonFields(string $type): array
    {
        $fields = ['number','date','supplier','supplierAddress','supplierPhone','supplierEmail','supplierWebsite','supplierNTN','customer','attention','mailing','factory','mobile','email','ntn','intro','terms','prepared','signature'];
        if (in_array($type, ['draft','proforma','commercial','contract'], true)) $fields = array_merge($fields, ['paymentTerms','deliveryTerms']);
        if (in_array($type, ['draft','proforma'], true)) $fields[] = 'validity';
        if (in_array($type, ['draft','proforma','commercial'], true)) $fields[] = 'gst';
        return $fields;
    }

    public static function rowFields(string $type): array
    {
        return match ($type) {
            'packing'=>['description','packages','gross_kg','net_kg','dimensions'],
            'gate_pass'=>['description','quantity','unit','remarks'],
            'contract'=>['description','quantity','unit','rate','hs_code'],
            default=>['description','quantity','unit','rate','hs_code','bags'],
        };
    }

    public static function legacy(array $data, string $type): array
    {
        $key = match ($type) {'draft','proforma'=>'proforma',default=>$type};
        $doc = $data[$key] ?? [];
        if (!$doc) return [];
        $rows = $data['lines_' . $type] ?? [];
        if ($type === 'contract') $rows = [['description'=>$doc['product_description'] ?? '', 'quantity'=>$doc['quantity'] ?? 0,'unit'=>'KG','unit_price'=>$doc['unit_price'] ?? 0]];
        $extra = array_intersect_key($doc, self::fields($type));
        $fields = [
            'number'=>$doc['invoice_no'] ?? $doc['packing_list_no'] ?? $doc['contract_no'] ?? $doc['gate_pass_no'] ?? '',
            'date'=>$doc['invoice_date'] ?? $doc['packing_date'] ?? $doc['contract_date'] ?? $doc['gate_pass_date'] ?? '',
            'supplier'=>$doc['exporter_name'] ?? $doc['seller_name'] ?? 'Bhatti Chemicals Industry',
            'supplierAddress'=>$doc['exporter_address'] ?? $doc['seller_address'] ?? '',
            'customer'=>$doc['buyer_name'] ?? '', 'mailing'=>$doc['buyer_address'] ?? '',
            'attention'=>$doc['consignee_name'] ?? '', 'factory'=>$doc['consignee_address'] ?? '',
            'mobile'=>$doc['buyer_tel'] ?? '', 'gst'=>$doc['gst_rate'] ?? 0,
            'paymentTerms'=>$doc['payment_terms'] ?? '', 'deliveryTerms'=>$doc['delivery_terms'] ?? '', 'terms'=>$doc['remarks'] ?? '',
        ];
        return ['fields'=>$fields,'extra'=>$extra,'legacy'=>$doc,'rows'=>array_map(static fn($r)=>$r + ['rate'=>$r['unit_price'] ?? 0], $rows)];
    }

    public static function save(int $id, int $accountId, string $type, array $payload, string $pdf): int
    {
        self::schema();
        $db = Database::connection();
        $db->beginTransaction();
        try {
            $f = array_replace(array_fill_keys(array_merge(self::commonFields($type), ['gst','paymentTerms']), ''), $payload['fields']);
            if (!$id) $id = DocumentRepository::createSet($accountId, $f['number'], Auth::userEmail() ?? '', $type);
            $previous = $id ? DocumentRepository::loadFull($id) : [];
            $key = in_array($type, ['draft','proforma'], true) ? 'proforma' : $type;
            $doc = $previous[$key] ?? [];
            $doc = array_replace($doc, $payload['extra'] ?? [], [
                'invoice_no'=>$f['number'],'packing_list_no'=>$f['number'],'contract_no'=>$f['number'],'gate_pass_no'=>$f['number'],
                'invoice_date'=>$f['date'],'packing_date'=>$f['date'],'contract_date'=>$f['date'],'gate_pass_date'=>$f['date'],
                'exporter_name'=>$f['supplier'],'seller_name'=>$f['supplier'],'exporter_address'=>$f['supplierAddress'],'seller_address'=>$f['supplierAddress'],
                'buyer_name'=>$f['customer'],'buyer_address'=>$f['mailing'],'buyer_tel'=>$f['mobile'],'consignee_name'=>$f['attention'],'consignee_address'=>$f['factory'],
                'payment_terms'=>$f['paymentTerms'],'delivery_terms'=>$f['deliveryTerms'] ?? '', 'remarks'=>$f['terms'],'gst_rate'=>(float)$f['gst'],
            ]);
            foreach (['validity_date','lc_date'] as $key) {
                if (array_key_exists($key, $doc) && $doc[$key] === '') $doc[$key] = null;
            }
            foreach (['freight','discount','insurance','total_packages','total_gross_kg','total_net_kg','total_cbm'] as $key) {
                if (array_key_exists($key, $doc)) $doc[$key] = (float)$doc[$key];
            }
            $rows = array_map(static function($r) {
                $r['unit_price'] = round((float)($r['rate'] ?? 0), 2);
                $r['quantity'] = round((float)($r['quantity'] ?? 0), 3);
                $q = (int)round($r['quantity'] * 1000);
                $cents = (int)round($r['unit_price'] * 100);
                $r['amount'] = intdiv($q * $cents + 500, 1000) / 100;
                foreach (['packages','gross_kg','net_kg'] as $key) {
                    if (isset($r[$key])) $r[$key] = $r[$key] === '' ? null : (float)$r[$key];
                }
                return $r;
            }, $payload['rows']);
            if ($type === 'packing') {
                foreach (['packages'=>'total_packages','gross_kg'=>'total_gross_kg','net_kg'=>'total_net_kg'] as $key=>$target) {
                    $entered = array_filter($payload['rows'], static fn($row)=>isset($row[$key]) && $row[$key] !== '');
                    if ($entered) $doc[$target] = round(array_sum(array_column($rows, $key)), 3);
                }
            }
            $doc['subtotal'] = array_sum(array_column($rows, 'amount'));
            $taxable = max(0, (int)round($doc['subtotal']*100) - (int)round((float)($doc['discount'] ?? 0)*100));
            $rate = (int)round((float)$doc['gst_rate'] * 100);
            $taxCents = intdiv($taxable, 10000) * $rate + intdiv(($taxable % 10000) * $rate + 5000, 10000);
            $doc['gst_amount'] = $taxCents / 100;
            $doc['total'] = ($taxable + $taxCents + (int)round(((float)($doc['freight'] ?? 0) + (float)($doc['insurance'] ?? 0))*100)) / 100;
            if ($type === 'contract') {
                $doc['product_description'] = implode("\n", array_column($rows, 'description'));
                $doc['quantity'] = array_sum(array_column($rows, 'quantity'));
                $doc['unit_price'] = $rows[0]['unit_price'] ?? 0;
                $doc['total_value'] = array_sum(array_map(static fn($r)=>(float)$r['quantity']*(float)$r['unit_price'], $rows));
            }
            DocumentRepository::setDocType($id, $type);
            match ($type) {
                'draft','proforma'=>DocumentRepository::saveProforma($id, $doc),
                'commercial'=>DocumentRepository::saveCommercial($id, $doc),
                'packing'=>DocumentRepository::savePacking($id, $doc),
                'contract'=>DocumentRepository::saveContract($id, $doc),
                'gate_pass'=>DocumentRepository::saveGatePass($id, $doc),
            };
            if ($type !== 'contract') DocumentRepository::saveLineItems($id, $type, $rows);
            $stmt = $db->prepare('INSERT INTO bci_documents (document_set_id,payload,pdf) VALUES (?,?,?) ON DUPLICATE KEY UPDATE payload=VALUES(payload), pdf=VALUES(pdf), version=version+1');
            $stmt->execute([$id,json_encode($payload, JSON_THROW_ON_ERROR),$pdf]);
            $db->prepare('UPDATE document_sets SET reference_no=? WHERE id=?')->execute([$f['number'],$id]);
            $db->commit();
            return $id;
        } catch (\Throwable $e) { $db->rollBack(); throw $e; }
    }
}
