<?php
class User {
    protected $nama;
    protected $noHp;

    public function __construct($nama, $noHp) {
        $this->nama = $nama; $this->noHp = $noHp; 
    }

    public function getNama() {
        return $this->nama;
    }
}

class Pelanggan extends User {
    private $poin = 0;

    public function tambahPoin($totalBayar) { 
        $this->poin += floor($totalBayar / 10000); 
    }

    public function getPoin() { 
        return $this->poin; 
    }
}

class Layanan {
    private $jenis; 
    private $tarif;
    private static $daftar = [
    "goRide Reguler" => 2500, 
    "goRide Prioritas" => 3000, 
    "goCar" => 4500, 
    "goCar XL" => 6000, 
    "goFood" => 2000];
    
    public function __construct($jenis) {
        $this->jenis = $jenis;
        $this->tarif = self::$daftar[$jenis] ?? 0;
    }
    public function getTarif() {
        return $this->tarif; }

    public function getJenis() { 
        return $this->jenis; }
}

class Voucher{
    private $kodeVoucher;
    private static $daftar = [
        "tanpaVoucher" => null,
        "HEMAT10" => 0.1,
        "HEMAT20" => 0.2,
        "HEMAT30" => 0.3
    ];

    public function __construct($kodeVoucher){
        $this->kodeVoucher = $kodeVoucher;
    }

    public function hitungDiskon($subTotal){
        return (self::$daftar[$this->kodeVoucher] ?? 0) * $subTotal;
    }

    public function getKode(){
        return $this->kodeVoucher ?: "Tidak Pakai";
    }

}

class Transaksi {
    private $pelanggan; 
    private $layanan; 
    private $voucher;
    private $jarak;
    
    public function __construct($pelanggan, $layanan, $voucher, $jarak) {
        $this->pelanggan = $pelanggan; 
        $this->layanan = $layanan; 
        $this->voucher = $voucher;
        $this->jarak = $jarak;
    }

    public function hitungSubTotal() { 
        return $this->jarak * $this->layanan->getTarif(); }

    public function proses() {
        $sub = $this->hitungSubTotal();
        $diskMem = ($sub > 50000) ? $sub * 0.05 : 0;

        $diskVoucher = $this->voucher->hitungDiskon($sub);
        
        $total = $sub - $diskMem - $diskVoucher;

        if ($total < 0) $total = 0;

        $this->pelanggan->tambahPoin($total);

        return [
            "subtotal" => $sub, 
            "diskon_member" => $diskMem,
            "diskon_voucher" => $diskVoucher,
            "total" => $total
        ];
    }
}



$hasil = null;
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama = $_POST['nama'];
    $noHp = $_POST['noHp'];
    $jarak = floatval($_POST['jarak']);
    $jenisLayanan = $_POST['layanan'];
    $voucher = $_POST['voucher'];

    if (empty($nama) || strlen($noHp) < 10 || $jarak <= 0) {
        $error = "Validasi Gagal! Nama wajib diisi, No HP min 10 digit, dan Jarak harus > 0.";
    } else {
        $pelanggan = new Pelanggan($nama, $noHp);
        $layanan = new Layanan($jenisLayanan);
        $voucher = new Voucher($voucher);
        
        $transaksi = new Transaksi($pelanggan, $layanan, $voucher, $jarak);
        $hasil = $transaksi->proses();
        $poin = $pelanggan->getPoin();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Ojek Online Premium</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; background-color: #f4f4f9; }
        .container { max-width: 500px; background: white; padding: 20px; border-radius: 8px; box-shadow: 0px 0px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, select { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        button { background: #28a745; color: white; padding: 10px; width: 100%; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        button:hover { background: #218838; }
        .result { background: #e9f7ef; border: 1px solid #1e7e34; padding: 15px; border-radius: 8px; max-width: 500px; }
        .error { color: red; font-weight: bold; }
    </style>
</head>
<body>

<div class="container">
    <h2>Form Order Ojek Online</h2>
    <?php if (isset($error)): ?>
        <p class="error"><?= $error ?></p>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label>Nama Pelanggan:</label>
            <input type="text" name="nama" required placeholder="Masukkan nama">
        </div>
        
        <div class="form-group">
            <label>No HP (Min 10 digit):</label>
            <input type="text" name="noHp" required placeholder="Contoh: 081234567890">
        </div>

        <div class="form-group">
            <label>Jarak Tempuh (Km):</label>
            <input type="number" step="0.1" name="jarak" required placeholder="Contoh: 7.5">
        </div>

        <div class="form-group">
            <label>Pilih Layanan:</label>
            <select name="layanan">
                <option value="goRide Reguler">goRide Reguler (Rp2.500/km)</option>
                <option value="goRide Prioritas">goRide Prioritas (Rp3.000/km)</option>
                <option value="goCar">goCar (Rp4.500/km)</option>
                <option value="goCar XL">goCar XL (Rp6.000/km)</option>
                <option value="goFood">goFood (Rp2.000/km)</option>
            </select>
        </div>

        <div class="form-group">
            <label>Voucher:</label>
            <select name="voucher">
                <option value="tanpaVoucher">Tanpa Voucher</option>
                <option value="HEMAT10">HEMAT10 (Diskon 10%)</option>
                <option value="HEMAT20">HEMAT20 (Diskon 20%)</option>
                <option value="HEMAT30">HEMAT30 (Diskon 30%)</option>
            </select>
        </div>

        <button type="submit">Proses Transaksi</button>
    </form>
</div>

<?php if ($hasil): ?>
<div class="result">
    <h3>Hasil Transaksi</h3>
    <p><strong>Nama Pelanggan:</strong> <?= htmlspecialchars($nama) ?></p>
    <p><strong>Layanan Pilihan:</strong> <?= $jenisLayanan ?> (Jarak: <?= $jarak ?> km)</p>
    <hr>
    <p>Subtotal: Rp <?= number_format($hasil['subtotal'], 0, ',', '.') ?></p>
    <p>Diskon Member (5%): -Rp <?= number_format($hasil['diskon_member'], 0, ',', '.') ?></p>
    <p>Diskon Voucher: -Rp <?= number_format($hasil['diskon_voucher'], 0, ',', '.') ?></p>
    <hr>
    <h4>TOTAL AKHIR: Rp <?= number_format($hasil['total'], 0, ',', '.') ?></h4>
    <p style="color: #1e7e34; font-weight: bold;">Poin Akumulasi Baru: +<?= $poin ?> Poin</p>
</div>
<?php endif; ?>

</body>
</html>