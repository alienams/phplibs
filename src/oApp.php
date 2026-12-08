<?php 
namespace Libams;

use \PDO; //wajib jika menggunakan PDO connection

class oApp {
	
	private $schemaCache = [];
	private $methods;
	public  $link;
	
	public $cSql = '';
	public $host = '';
	public $port = '';
	public $userdb = '';
	public $db = '';
	public $passdb = '';
	public $idapp = '';
	public $dsn = '';
	public $oData = [];
	public $bulksql=[];
	public $result_bulk_sql=[];
	public $bulk_sql_error=[];

	public function __construct($idapp='',$host='127.0.0.1',$udb='root',$pwddb='',$db='',$port='3306',$setmem='128M',$lconnect = true) 
	{
	 
		$this->cSql = '';
		$this->host=$host;
		$this->port=$port;
		$this->userdb=$udb;
		$this->db=$db;
		$this->passdb=$pwddb;
		$this->idapp= isset($idapp) ? $idapp : '';
		$this->dsn='';
		$this->oData= [];
		$this->bulksql = [];
		$this->result_bulk_sql=[];
		$this->bulk_sql_error=[];

		set_exception_handler(function($e) {
    	 	http_response_code(200);
    		header('Content-Type: application/json');
    		echo json_encode(["status" => 0, "msg" => "Fatal error: " . $e->getMessage()]);
    		exit;
		});

		if ( ! file_exists(__DIR__.'/conf'))
		{
			mkdir(__DIR__."/conf",0775,true);	
		}

		//if ( ! file_exists(dirname(__dir__,1)."/conf/config.inc.conf") )
		//{
		//	$fo = fopen(dirname(__dir__,1)."/conf/config.inc.conf","w");
		//	fclose($fo);
		//	file_put_contents(dirname(__dir__,1)."/conf/config.inc.conf","host=localhost".PHP_EOL , FILE_APPEND | LOCK_EX);
		//	file_put_contents(dirname(__dir__,1)."/conf/config.inc.conf","db=".PHP_EOL , FILE_APPEND | LOCK_EX);
		//	file_put_contents(dirname(__dir__,1)."/conf/config.inc.conf","port=3306".PHP_EOL , FILE_APPEND | LOCK_EX);
		//	file_put_contents(dirname(__dir__,1)."/conf/config.inc.conf","userdb=".PHP_EOL , FILE_APPEND | LOCK_EX);
		//	file_put_contents(dirname(__dir__,1)."/conf/config.inc.conf","passdb=".PHP_EOL , FILE_APPEND | LOCK_EX);
		//}

		//Setup memory awal yang digunakan
		ini_set("memory_limit",$setmem);

		//Bentuk property koneksi  ke data base 
		if ( $lconnect ) {
		$this->connect();
		}
	}
	
	public  function test()
	{
		return phpversion()." Ready " ;
	}
	
	public  function connect()
	{
		if ($this->link instanceof PDO) {
			return true;
		}
		try 
		{
			$this->dsn="mysql:dbname=".$this->db.";host=".$this->host.";charset=utf8";
			
			$this->link = new PDO($this->dsn,$this->userdb,$this->passdb,
			[
				PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,     // Aktifkan error mode exception
				PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Ambil data sebagai array asosiatif
				PDO::ATTR_CASE => PDO::CASE_LOWER  // agar nama kolom dari table konsisten selelu hurf kecil
				 
			]);
			
			 
			return true;

		}catch (PDOException $e) 
		{ 
			throw new Exception("Gagal koneksi ke database: " . $e->getMessage());
			return false;
		}
	}


	public function to_sql($nametable,$mode_operation,$array,$txtcriteria)
	{
		$this->connect();
		
		// Mengamankan nama tabel dari SQL Injection manual
		$nametable = preg_replace('/[^a-zA-Z0-9_]/', '', $nametable);
		$sql = "show columns from ".$nametable;
		$rq = $this->link->query($sql);
		$rcv = $array;
		$arraykeys = array_keys($array);
		$nkolom = count($rcv);

		switch($mode_operation) {
			case "ADD" :
				$cmm = "insert into ".$nametable."(";
				$val = "(";
				while ($pointer_kolom = $rq->fetch(PDO::FETCH_OBJ)) {
					for ($look = 0; $look < $nkolom ;$look++) {
						if ( strtolower(trim($pointer_kolom->Field)) == strtolower(trim($arraykeys[$look])) ) {
							$cmm .= $pointer_kolom->Field.",";
							// Menggunakan quote() pdo agar input aman dari SQL Injection
							$val .=  $this->link->quote($rcv[$arraykeys[$look]]).",";
						} 
					} 
				}
				$cmm = substr($cmm,0,strlen($cmm)-1).")values";
				$val = substr($val,0,strlen($val)-1).")";
				$cmm .= $val ;
				break ;

			case "UPDATE":
				$cmm = "update ".$nametable." set ";
				while ($pointer_kolom = $rq->fetch(PDO::FETCH_OBJ)) {
					for ($look = 0; $look < $nkolom ;$look++) {
						if ( strtolower(trim($pointer_kolom->Field)) == strtolower(trim($arraykeys[$look])) ) {
							$cmm .=  $pointer_kolom->Field."=".$this->link->quote($rcv[$arraykeys[$look]]).",";
						} 
					}
				}
				$cmm = substr($cmm,0,strlen($cmm)-1)." where ".$txtcriteria;
				break;

			case "DELETE":
				$cmm = "delete from  ".$nametable." where ".$txtcriteria;
				break;
				
			case "OPT":
				$cmm = "";
				while ($pointer_kolom = $rq->fetch(PDO::FETCH_OBJ)) {
					for ($look = 0; $look < $nkolom ;$look++) {
						if ( $pointer_kolom->Field == $arraykeys[$look]) {
							$cmm .=  $pointer_kolom->Field."=".$this->link->quote($rcv[$arraykeys[$look]]).",";
						}
					}
				}
				$cmm = substr($cmm,0,strlen($cmm)-1);
				break;

			default :
				$cmm = "select 'error sql command' as pesan";
				break;
		}
		return $cmm;
	} 

	public function build_sql_bulk()
	{
		return $this->exec_bulk_sql = implode(";\n",$this->bulksql);
	}


	public  function ptable_to_array($sql=null)
	{
		if ( ! $this->link ) {return array("status"=>0,"msg"=>"Link tidak tersedia"); }
		
		if ( ! empty($sql) )
		{
			$rest = $this->link->query($sql) ;
			if ($rest === false  )
				{
					$errorInfo = $this->link->errorInfo();
        			return array("status" => 0, "msg" => "Query Error: " . $errorInfo[2]);
				}
			$response = $rest->fetchAll(PDO::FETCH_ASSOC);
			$rest->closeCursor(); 
			return 	 $response;
		}else
		{
			return array("status"=>0,"msg"=>"Perintah query is null "); 
		}
		 
		 
	} #end of myobj_table_to_array


	public function ptable_to_json($sql)
	{
	if ( $this->connect() )
	{
		$response = array();
		if ( $rest = $this->link->query($sql) )
		{
			while ( $brs =  $rest->fetch(PDO::FETCH_ASSOC) )
			{
				array_push($response,$brs);
			}
		} 
		return $response;
	}else
	{
		return "Gagale konek ke servers";
	}


	} #End of myobj_table_to_json

	public function ptable_to_object($sql)
	{
		if ( $this->connect() )
		{
			$response=[];
			$nloop = 0;
			if ( $rest = $this->link->query($sql) )
			{
				while ( $brs =  $rest->fetch(PDO::FETCH_OBJ) )
				{
					$response[$nloop] =  $brs;	 
					$nloop ++;
				}
			} 
			$totaldata = count($response);

			if ( $totaldata === 1 )
				{
					return 	 $response[0];
				}elseif ( $totaldata > 1 )
				{
					return 	 $response;
				}else{
					return null ;
				}
		}else
		{
			return null;
		}
	} #end of myobj_table_to_object

	public  function execute_sql($cSql)
	{
		$data = [];
		try 
		{
			$this->connect();
			$this->link->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
			$stmt = $this->link->prepare($cSql);
			$sresult = $stmt->execute();
			// Mengambil semua baris data sebagai array asosiatif
        	$data = $stmt->fetchAll(PDO::FETCH_ASSOC);
			$sresult=array("status"=>1,"msg"=>"Success","result"=>$sresult,"data"=>$data) ;
		}
		catch (PDOException $e)
		{
			$sresult=array("status"=>0);
		}
		catch (Exception $e)
		{
			$sresult=array("status"=>0);
		}
		return  $sresult;
	} #end of execute_sql


	public function ptable_to_xml($oData)
	{
	  
	  $nomor=1;
	  
	  $xml = new \SimpleXMLElement('<table/>');
	  forEach($oData as $key=>$val)
		{
			$row = $xml->addChild("row");  
			$keys = array_keys((array)$val);
			forEach($keys as $x=>$y)
			{
				$xk=$keys[$x];
				//Mencegah adanya karakter khusu yang membuat error generate XML
				$xl=htmlspecialchars($val->$xk, ENT_XML1 | ENT_QUOTES, 'UTF-8'); 
				$row->addChild("$xk",$xl ); 
				$row->addChild("rowid", $nomor); 
			}
			 $nomor ++;
		}
		return $xml->asXML();
	}
	
	public function xml_to_array($oXml)
	{
		$xml = simplexml_load_string($oXml);
		$json = json_encode($xml);
		$array = json_decode($json,TRUE);
		return $array ;
		
	}
	
	public function xml_to2_array($oXml)
	{
		$xml = new SimpleXMLElement($oXml,LIBXML_NOCDATA);
		return (array)$xml;
		
	}
	
	public function remove_special_char($cVars)
    {
		$creturn = trim(str_replace(array('&'),' dan ',$cVars));
    	return trim(str_replace(array('/','#','$','&','@','!','/','<','>','%'),' ',$creturn));
    }
	
	public function date_to_mysqlformat($xdate)
	{
		return date("Y-m-d",strtotime($xdate));
	}

	public function get_id_trx($iddoc='DOC',$kcabang='',$userid='WEB',$nlencounter=1)
	{
		$this->connect();
		
		// Menggunakan PDO::quote() untuk mencegah SQL Injection fatal pada value variabel
		$iddoc_q = $this->link->quote($iddoc);
		$kcabang_q = $this->link->quote($kcabang);
		$userid_q = $this->link->quote($userid);
		$nlencounter_q = (int)$nlencounter;

		$sqlid = "select get_document_id($iddoc_q,$kcabang_q,$userid_q,$nlencounter_q) as iddocument";
		$ids = $this->ptable_to_object($sqlid);
		
		if (!empty($ids) && isset($ids[0]->iddocument)) {
			return $ids[0]->iddocument;
		}

		throw new Exception("Gagal mendapatkan ID Transaksi dari database.");
	}

	public function reset_trx_id($id='')
	{
		$this->connect();
		$sql = "delete from counterid where getid='$id'"; 
		$this->link->query($sql );
	}


	public function arrayToXml_old(array $data, string $root = 'root', string $itemName = 'item'): string
    {
        $xml = new \SimpleXMLElement("<?xml version=\"1.0\" encoding=\"UTF-8\"?><$root/>");
		
		if (!empty($data) && !is_array(reset($data))) {
			$data = [$data]; // Paksa bungkus menjadi array 2 dimensi
		}

        $this->buildXml($data, $xml, $itemName);

        return trim($xml->asXML());
    }
	
	public function arrayToXml(array $data, string $root = 'root', string $itemName = 'item'): string
	{
		// 1. Inisialisasi XMLWriter
		$writer = new \XMLWriter();
		
		// 2. Gunakan memory buffer untuk menampung string hasil secara streaming
		$writer->openMemory();
		
		// 3. Set indentasi agar rapi (opsional)
		$writer->setIndent(false);
		
		// 4. Mulai Dokumen XML
		$writer->startDocument('1.0', 'UTF-8');
		$writer->startElement($root); // Membuka tag <root>

		// 5. Pastikan format array konsisten (2 Dimensi)
		if (!empty($data) && !is_array(reset($data))) {
			$data = [$data];
		}

		// 6. Loop data secara streaming (Sangat hemat memori!)
		foreach ($data as $row) {
			$writer->startElement($itemName); // Membuka tag <item>
			
			foreach ($row as $key => $value) {
				// Tulis tag kolom secara dinamis (misal: <id>350</id>)
				$writer->startElement($key);
				
				// Amankan nilai dari karakter khusus XML seperti &, <, >
				$writer->text($value ?? ''); 
				
				$writer->endElement(); // Menutup tag kolom
			}
			
			$writer->endElement(); // Menutup tag </item>
			
			// Trik Opsional: Jika data sangat besar (di atas 10rb baris), 
			// Anda bisa melakukan echo dan mengosongkan buffer secara berkala di sini.
		}

		$writer->endElement(); // Menutup tag </root>
		$writer->endDocument();

		// 7. Ambil hasil string XML utuh dan kembalikan
		return $writer->outputMemory();
	}

	

    private function buildXml($data, &$xml, $itemName)
    {
        foreach ($data as $key => $value) {

            // handle numeric index
            if (is_numeric($key)) {
                $key = $itemName;
            }

            // sanitize tag
            $key = preg_replace('/[^a-zA-Z0-9_\-]/', '', $key);

            if (is_array($value)) {

                $subnode = $xml->addChild($key);
                $this->buildXml($value, $subnode, $itemName);

            } else {

                // handle boolean
                if (is_bool($value)) {
                    $value = $value ? 'true' : 'false';
                }

                // handle null
                if (is_null($value)) {
                    $value = '';
                }

                $xml->addChild($key, htmlspecialchars((string)$value));
            }
        }
    }
	public function addBulksql($sql)
	{
		$this->bulksql[] = ["sql"=>$sql,"status"=>"","error"=>"","roweffec"=>0];
	}
	public function addBulk_error_sql($sql)
	{
		$this->bulk_sql_error[] = $sql;
	}
	public function clearBulksql()
	{
		$this->bulksql=[];
	}
	public function addExecBulksql($sql=null)
	{
		$this->result_bulk_sql[]= $sql;
	}
	
	public function exec_bulk_sql($oBulk = null)
	{	
		// Jika $oBulk kosong/null, otomatis pakai $this->bulksql
		$oBulk = $oBulk ?? $this->bulksql;
		$this->bulk_sql_error = [];
		
		if (!is_array($oBulk) || empty($oBulk)) {
			throw new \Exception("Data bulk SQL kosong atau bukan berupa array.");
		}

		// Pastikan koneksi database berhasil (jika gagal, otomatis memicu global handler)
		$this->connect();
		
		try {
			// Mulai transaksi database
			$this->link->beginTransaction();
			
			foreach ($oBulk as $idx => &$sql) {
				// PDO::exec akan otomatis melempar Exception jika query gagal/salah sintaks
				$result = $this->link->exec($sql["sql"]);
				
				// Baris di bawah ini hanya berjalan jika query BERHASIL
				$sql["status"] = "Success";
				$sql["roweffec"] = $result;
				
				// Pastikan method ini ada di class Anda
				if (method_exists($this, 'addExecBulksql')) {
					$this->addExecBulksql($sql);
				}
			}
			
			// Jika semua query sukses tanpa error, simpan permanen ke database
			$this->link->commit();
			$lSuccess = true;

		} catch (\Exception $e) { 
			// JIKA TERJADI ERROR: Batalkan semua perubahan yang sempat masuk
			if ($this->link instanceof \PDO && $this->link->inTransaction()) {
				$this->link->rollback();
			}

			$lSuccess = false;
			
			// Catat detail error ke log internal jika variabel $sql tersedia
			if (isset($sql)) {
				$sql["error"] = $e->getMessage();
				if (method_exists($this, 'addBulk_error_sql')) {
					$this->addBulk_error_sql($sql);
				}
			}

			// LEMPAR ERROR KE PENGENDALI UTAMA (Construct)
			// Ini wajib agar browser langsung menampilkan JSON error yang rapi
			throw new \Exception("Gagal mengeksekusi Bulk SQL. Alasan: " . $e->getMessage());
		}
		 
		// Bersihkan array bulk setelah selesai
		if (method_exists($this, 'clearBulksql')) {
			$this->clearBulksql();
		} else {
			$this->bulksql = []; // fallback jika fungsi clear tidak ada
		}
		
		return $lSuccess;
	}

	
	
	
	public function load_table_schema($tb='')
	{
		if ( $this->connect() )
		{
			$sql = "select column_name,data_type,character_maximum_length,numeric_precision,numeric_scale,column_key
			FROM INFORMATION_SCHEMA.COLUMNS WHERE  TABLE_NAME ='$tb' AND TABLE_SCHEMA = DATABASE()
			"; 
			
			$oTbles = $this->ptable_to_array($sql);
			
			$xml = new \SimpleXMLElement("<?xml version=\"1.0\" encoding=\"UTF-8\"?><table/>");
			forEach($oTbles as $keys=>$vals)
			{
				$tdcols = $xml->addChild('row');
				$tdcols->addChild('fields', htmlspecialchars($vals["column_name"] ?? ''));
				$tdcols->addChild('type', htmlspecialchars($vals["data_type"] ?? ''));
				$tdcols->addChild('nwidth', htmlspecialchars((string)($vals["character_maximum_length"] ?? 0)));
				$tdcols->addChild('numscale', htmlspecialchars((string)($vals["numeric_precision"] ?? 0)));
				$tdcols->addChild('decimals', htmlspecialchars((string)($vals["numeric_scale"] ?? 0)));
				
			}
	 
			return trim($xml->asXML());
		}else
		{
			return false ;
		}
		 
	}
	
	public function get_external_data($cUrl=null)
	{
		$oCurl = curl_init();
		curl_setopt($oCurl,CURLOPT_URL,$cUrl);
		curl_setopt($oCurl, CURLOPT_RETURNTRANSFER, true); 
		$response = curl_exec($oCurl);
		if (curl_errno($oCurl)) {
			$rsp["status"] = 0;
			$rsp["message"] = curl_error($oCurl);
			$rsp["data"]= [];

		}else
		{
			$rsp["status"] = 1;
			$rsp["messagege"] = "Success";
			$rsp["data"]= json_decode($response, true);
			
		}
		curl_close($oCurl);
		return $rsp;
	}
	
	
	public function table_scheme($table=null)
	{
		
		$fields = $this->ptable_to_array("describe $table");
		$x = $this->schemaCache[$table] = array_keys($fields);
		
		return $x;
	}
	
	public function __get($tbname)
	{
		$this->connect();
		return new tbModels($this->link , $tbname);
	}
} #ENd of Classs


class tbModels{
	private $link ;
	private $tbname ;
	private $keyprimary ;
	private $Keyuniq; 
	
	// Tambahkan properti command agar terdaftar di kelas
    private string $primaryCommand;
    private string $UniqCommand;



	public function  __construct($nlink,$tbnames)
	{
		$this->primaryCommand="SHOW KEYS FROM $tbnames WHERE Key_name = 'PRIMARY'";
		$this->UniqCommand ="SHOW INDEX FROM $tbnames WHERE Non_unique = 0 AND Key_name != 'PRIMARY'";
		$this->tbname = $tbnames;
		$this->link = $nlink;

		#//ambil kolom primary 
		$getColsPrimary = $this->link->query($this->primaryCommand);
		$fetch_col_primary = $getColsPrimary->fetchAll(PDO::FETCH_ASSOC);
		$this->keyprimary = array_column($fetch_col_primary,'Column_name');

		//Ambil column uniq jika ada 
		$getColUniq = $this->link->query($this->UniqCommand);
		$fetch_col_uniq = $getColUniq->fetchAll(PDO::FETCH_ASSOC);
		$this->Keyuniq = array_column($fetch_col_uniq,'Column_name');

	}

	public function add(array $data,$onDuplicate = False)
	{
		if (empty($data)) return false;

		//Ini penting jika data yang dikirm hanya satu agar tidak error
		if (!isset($data[0]) || !is_array($data[0])) {
        	$data = [$data];
    	}
		$namakolom = array_keys($data[0]);
		$jumlahkolom = count($namakolom);
		$genKolom = implode(",",$namakolom);
		$placehplder = implode(",",array_map(fn($k) => ':'.$k,$namakolom));
		$sql = "insert into {$this->tbname} ($genKolom) values ($placehplder) ";

		if ( $onDuplicate )
			{
				$sql .="on duplicate key update ";
				$setCols = [];
				forEach($namakolom as $cols)
				{
					$setCols[] = "{$cols} = values({$cols})" ;
				}
				$sql .=" ".implode(", ",$setCols);
			}
		 
		return $this->executesql($sql,$data);
		 
	}

	public function update(array $data,$where ='')
	{
		if (empty($data)) return false;

		//Ini penting jika data yang dikirm hanya satu agar tidak error
		if (!isset($data[0]) || !is_array($data[0])) {
        	$data = [$data];
    	}
		
		if ( empty($where) )
			{
				 
				if ( count($this->keyprimary) > 0 )
				{
					foreach($this->keyprimary as $wkey)
						{
							//unset($data[0][$wkey]);
							$where .= $wkey.'= :'.$wkey.' and ';
						}
					 
				}elseif ( count($this->Keyuniq) > 0 )
				{
					 foreach($this->Keyuniq as $wkey)
						{
							//unset($data[0][$wkey]);
							$where .= $wkey.'=  :old_'.$wkey.' and ';
						}

				}else
				{
					$where = "";
				}

				//potong kata end diakhir sqlcommand
				$where = rtrim(trim($where),"and");
			}

		$cols = array_keys($data[0]);
		$updcols = [];
		forEach($cols  as $ckey)
		{
			$updcols[] = $ckey.'=:'.$ckey;
		}
		$csql = "UPDATE {$this->tbname}  set ".implode(",",$updcols)." where  {$where}";
		if ( !empty($where) )
		{
			$ste = $this->link->prepare($csql);	
			forEach($data as $rows)
			{
				$execid = $ste->execute($rows);
			}
			
		}else
		{
			$execid = -10;
		}
		return $execid  ;
	}

	public function delete($criteria = '',array $oData)
	{
		$csql = "delete from {$this->tbname} where {$criteria} ";
		$ste = $this->link->prepare($csql);	
		$execid = $ste->execute($oData);
		return $execid ;

	}

	public function getData($cColumn = '*',$where = '',$cOptions = '')
	{
		$sql = "select {cColumn} from {$this->tbname}";

		if ( !empty($where) )
			{
				$sql .=' where  {$where}';
			}
		$sql .= ' {cOptions}';
		return $sql;
	}

	public function executesql($csql , $xdata)
	{
		$nreturn = 0;
		$ste = $this->link->prepare($csql);
		$params = [];
		forEach($xdata as $row)
		{
			$params[] =  array_combine(array_map(fn($key) => ':'.$key,array_keys($row)),$row);
		}
		forEach($params as $q)
		{
			$nreturn = $ste->execute($q);
		}
		
		return $nreturn;
	}

}
