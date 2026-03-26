<?php

// Salesforce Authentication - Get Access Token (OAuth)
$clientId = '3MVG9Ad63aSBaPESDaH8VEsAxzYtAV6WmzRu0362zR7VOfZ5xVRYcDThEOT.5FHIVlbCg2DIqqBBFSjEtHqRE';
$clientSecret = 'AD6D2B43FC839D78471D4AE6DD816E6FA72037D43CD55F7A971F38C5114278C9';

$loginUrl = 'https://d300000006hmxeau--devpartial.sandbox.my.salesforce.com/services/oauth2/token';

$oid = $_REQUEST['oid'];

$row = [
    'company' => 'Five Nations Energy Inc.',
    'phone' => '(705) 268-0056',
    'email' => 'jahanzaibkhanrana@gmail.com',
    'address' => '123 Main St',
    'city' => 'Toronto',
    'province' => 'ON',
    'zip' => 'M5G 2C3',
    'fname' => 'Jahanzaib',
    'lname' => 'Khan',
    'title' => 'Mr.',
    'sf_opportunity_id' => '',
    'owner_sf_id' => '',
    'course_code' => 'COURSE101',
    'source' => 'Web',
    'total_cost' => 10000,
    'oq_course_acronym' => 'C101'
];

// Step 1: Authenticate and get access token
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $loginUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'grant_type' => 'client_credentials',
    'client_id' => $clientId,
    'client_secret' => $clientSecret
]));

$response = curl_exec($ch);

if (curl_errno($ch)) {
    $err = curl_error($ch);
    curl_close($ch);
    echo json_encode(['success' => false, 'error' => $err]);
    exit;
}

curl_close($ch);

$response_data = json_decode($response, true);
$accessToken = $response_data['access_token'];
$instanceUrl = $response_data['instance_url'];
  

///////////////////////////////////////
// STEP 1 - SEARCH FOR SF ACCOUNT MATCH
///////////////////////////////////////
if(!isset($row['sf_opportunity_id']) || $row['sf_opportunity_id'] == "") {
    if (!isset($_REQUEST['sfaid']) || $_REQUEST['sfaid'] == "") {
        $accountQuery = "SELECT Id, Name, Phone, ShippingStreet, ShippingCity, ShippingState, ShippingPostalCode FROM Account WHERE Name = '$row[company]' OR Phone = '$row[phone]'";
        $accountCh = curl_init();
        curl_setopt($accountCh, CURLOPT_URL, $instanceUrl . '/services/data/v50.0/query?q=' . urlencode($accountQuery));
        curl_setopt($accountCh, CURLOPT_HTTPHEADER, ["Authorization: Bearer $accessToken"]);
        curl_setopt($accountCh, CURLOPT_RETURNTRANSFER, 1);
        $accountResponse = curl_exec($accountCh);
        curl_close($accountCh);
        $accounts = json_decode($accountResponse, true);
        
        // Step 3: Search for matching Salesforce Contacts
        $contactQuery = "SELECT Id, AccountId, Name, Phone, Email FROM Contact WHERE Phone = '$row[phone]' OR Email = '$row[email]'";
        $contactCh = curl_init();
        curl_setopt($contactCh, CURLOPT_URL, $instanceUrl . '/services/data/v50.0/query?q=' . urlencode($contactQuery));
        curl_setopt($contactCh, CURLOPT_HTTPHEADER, ["Authorization: Bearer $accessToken"]);
        curl_setopt($contactCh, CURLOPT_RETURNTRANSFER, 1);
        $contactResponse = curl_exec($contactCh);
        curl_close($contactCh);
        $contacts = json_decode($contactResponse, true);
        
        // Step 4: Display order details
        ?>
        <fieldset class="fieldsetcolor">
        <legend>Order Information</legend>
        Company: <?=$row['company']?> <br>
        Address: <?=$row['address']?> <?=$row['city']?> <?=$row['province']?> <?=$row['zip']?><br>
        Phone: <?=$row['phone']?> Email: <?=$row['email']?><br>
        Contact: <?=$row['fname']?> <?=$row['lname']?> <br>
        </fieldset>
        
        <!-- Step 5: Display matching Salesforce Accounts -->
        <fieldset class="fieldsetcolor">
        <legend>Accounts found in Salesforce</legend>
        <?php
        if (!empty($accounts['records'])) {
            foreach ($accounts['records'] as $account) {
                echo $account['Name'] . " " . $account['ShippingStreet'] . " " . $account['ShippingCity'] . " " . $account['ShippingState'] . " " . $account['ShippingPostalCode'] . " " . $account['Phone'] . " --- <a href='?oid=$oid&sfaid=" . $account['Id'] . "'>Use this account</a><br>";
            }
        }
        ?>
        </fieldset>
        
        <!-- Step 6: Display matching Salesforce Contacts -->
        <fieldset class="fieldsetcolor">
        <legend>Contacts found in Salesforce</legend>
        <?php
        if (!empty($contacts['records'])) {
            foreach ($contacts['records'] as $contact) {
                echo $contact['Name'] . " --- " . $contact['Phone'] . " " . $contact['Email'] . " --- <a href='?oid=$oid&sfcid=" . $contact['Id'] . "&sfaid=" . $contact['AccountId'] . "&save_account=true'>Use this contact</a><br>";
            }
        }
        ?>
        </fieldset>
        
        <!-- Step 7: No matches? Options to create a new account or skip -->
        <fieldset class="fieldsetcolor">
        <legend>No matches?</legend>
        <a href="?oid=<?=$oid?>&sfaid=new">Create a new Salesforce account</a><br>
        <a href="?oid=<?=$oid?>&sfaid=pass">Continue without a Salesforce account match</a>
        </fieldset>
    
        <?php
    } else if (isset($_REQUEST['sfaid']) && $_REQUEST['sfaid'] == "new") {

        ///////////////////////////////////////
        // STEP 1.5 - CREATE SF ACCOUNT
        ///////////////////////////////////////

        ?>
        <fieldset class="fieldsetcolor">
            <legend>Enter new Salesforce account information</legend>
            Company: <input type="text" name="company" value="<?=$row['company']?>" /> <br>
            Address: <input type="text" name="address" value="<?=$row['address']?>" /> 
            <input type="text" name="city" value="<?=$row['city']?>" /> 
            <input type="text" name="province" value="<?=$row['province']?>" /> 
            <input type="text" name="zip" value="<?=$row['zip']?>" /><br>
            Phone: <input type="text" name="phone" value="<?=$row['phone']?>" /><br>
            Contact: <input type="text" name="first_name" value="<?=$row['fname']?>" /> 
            <input type="text" name="last_name" value="<?=$row['lname']?>" /> 
            <input type="text" name="title" value="<?=$row['title']?>" /><br>
            <input type="submit" value="Create SF account" />
        </fieldset>
        <?php
        die();

    } else if (
        isset($_REQUEST['sfaid']) &&
        $_REQUEST['sfaid'] != "" &&
        $_REQUEST['sfaid'] != "new" &&
        (!isset($_REQUEST['sfcid']) || $_REQUEST['sfcid'] == "")
    ) {
        ///////////////////////////////////////
        // STEP 2 - CREATE SF OPPORTUNITY
        ///////////////////////////////////////

        // $expQuery = mysql_query("SELECT DATE_ADD(issued_date, INTERVAL 90 DAY) as expiry FROM onsite_quotes WHERE onsite_quote_id = '" . mysql_real_escape_string($_REQUEST['oid']) . "'");
        // $exp = mysql_fetch_array($expQuery);
            $exp['expiry'] = date('Y-m-d', strtotime('+90 days'));

        if ($exp["expiry"] == "") {
            // $expQuery = mysql_query("SELECT DATE_ADD(CURDATE(), INTERVAL 90 DAY) as expiry");
            // $exp = mysql_fetch_array($expQuery);
            $exp['expiry'] = date('Y-m-d', strtotime('+90 days'));
        }

        if ($row['owner_sf_id'] == "") {
            // global $user_id;
            // $result = mysql_query("SELECT * FROM admin_users WHERE admin_user_id='" . mysql_real_escape_string($user_id) . "'");
            // $row3 = mysql_fetch_array($result);
            // $owner_id = $row3['owner_sf_id'];
            $owner_id = '00530000000uLpq';
        } else {
            // $owner_id = $row['owner_sf_id'];
            $owner_id = '00530000000uLpq';
        }

        $opportunity_name = $row['course_code'] . " " . $row['company'] . " " . $row['city']; // . " " . show_prvnc_name($row['province']) . " " . $row['oq_course_acronym'];

        $opportunityPayload = [
            "name" => $opportunity_name,
            "leadSource" => $row['source'],
            "quoteAmount" => $row['total_cost'],
            "closeDate" => $exp['expiry'],
            "ownerId" => $owner_id
        ];

        if ($_REQUEST['sfaid'] != "pass") {
            $opportunityPayload["accountId"] = $_REQUEST['sfaid'];
        }

        $oppCh = curl_init();
        curl_setopt($oppCh, CURLOPT_URL, $instanceUrl . '/services/apexrest/webadmin/opportunity');
        curl_setopt($oppCh, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($oppCh, CURLOPT_POST, true);
        curl_setopt($oppCh, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer $accessToken",
            "Content-Type: application/json"
        ]);
        curl_setopt($oppCh, CURLOPT_POSTFIELDS, json_encode($opportunityPayload));

        $oppResponse = curl_exec($oppCh);

        if (curl_errno($oppCh)) {
            $err = curl_error($oppCh);
            curl_close($oppCh);
            die("Opportunity create error: " . $err);
        }

        curl_close($oppCh);

        $oppData = json_decode($oppResponse, true);

        // adjust according to actual API response
        $sfoid = '';
        if (isset($oppData['id'])) {
            $sfoid = $oppData['id'];
        } elseif (isset($oppData['opportunityId'])) {
            $sfoid = $oppData['opportunityId'];
        }

        if ($sfoid == "") {
            echo "<pre>";
            print_r($oppData);
            echo "</pre>";
            die("Opportunity created response received, but opportunity id not found.");
        }

        // save SF opportunity id back in DB like original script
        // mysql_query("UPDATE onsite_quotes SET sf_opportunity_id = '" . mysql_real_escape_string($sfoid) . "' WHERE onsite_quote_id = '" . mysql_real_escape_string($_REQUEST['oid']) . "'") or die(mysql_error());

        // if account was skipped, stop here
        if ($_REQUEST['sfaid'] == "pass") {
            echo "<fieldset class='fieldsetcolor'>";
            echo "<legend>Opportunity Created</legend>";
            echo "Opportunity created without Salesforce account match.<br>";
            echo "Opportunity ID: " . $sfoid;
            echo "</fieldset>";
            die();
        }

        // fetch contacts for selected account like original script
        $accountContactsQuery = "SELECT Id, AccountId, Name, Phone, Email FROM Contact WHERE AccountId = '" . $_REQUEST['sfaid'] . "'";
        $accountContactCh = curl_init();
        curl_setopt($accountContactCh, CURLOPT_URL, $instanceUrl . '/services/data/v50.0/query?q=' . urlencode($accountContactsQuery));
        curl_setopt($accountContactCh, CURLOPT_HTTPHEADER, ["Authorization: Bearer $accessToken"]);
        curl_setopt($accountContactCh, CURLOPT_RETURNTRANSFER, 1);
        $accountContactResponse = curl_exec($accountContactCh);
        curl_close($accountContactCh);

        $accountContacts = json_decode($accountContactResponse, true);

        ?>
        <fieldset class="fieldsetcolor">
            <legend>Quote information</legend>
            Company: <?=$row['company']?> <br>
            Address: <?=$row['address']?> <?=$row['city']?> <?=$row['province']?> <?=$row['zip']?><br>
            Phone: <?=$row['phone']?> Email: <?=$row['email']?><br>
            Contact: <?=$row['fname']?> <?=$row['lname']?> <?=$row['title']?>
        </fieldset>

        <fieldset class="fieldsetcolor">
            <legend>Contacts found in Salesforce for chosen account</legend>
            <?php
            if (!empty($accountContacts['records'])) {
            foreach ($accountContacts['records'] as $contact) {
                echo $contact['Name'] . " " . $contact['Phone']
                . " --- <a href='?oid=" . $_REQUEST['oid'] . "&sfaid=" . $_REQUEST['sfaid'] . "&sfoid=" . $sfoid . "&sfcid=" . $contact['Id'] . "'>Mark this contact as primary role</a><br>";
            }
            } else {
            echo "No contacts found for this account.<br>";
            }
            ?>
        </fieldset>

        <fieldset class="fieldsetcolor">
            <legend>No matches?</legend>
            <a href="?oid=<?=$_REQUEST['oid']?>&sfaid=pass&sfcid=pass&sfoid=<?=$sfoid?>">Continue without a Salesforce contact match</a>
        </fieldset>
        <?php
        die();
    } else if (isset($_REQUEST['sfcid']) && $_REQUEST['sfcid'] != "pass") {
        
        ///////////////////////////////////////
		// STEP 3 - ASSIGN CONTACTS TO OPPORTUNITY
		///////////////////////////////////////

		if($_REQUEST['save_account']=="true") {

			// $query = "SELECT DATE_ADD(issued_date,INTERVAL 90 DAY) as expiry from onsite_quotes where onsite_quote_id = $_REQUEST[oid]";
			// $result = mysql_query($query) or die(mysql_error());
			// $exp=mysql_fetch_array($result);
            
            $exp['expiry'] = date('Y-m-d', strtotime('+90 days'));

            if ($row['owner_sf_id'] == "") {
                // global $user_id;
                // $result = mysql_query("SELECT * FROM admin_users WHERE admin_user_id='" . mysql_real_escape_string($user_id) . "'");
                // $row3 = mysql_fetch_array($result);
                // $owner_id = $row3['owner_sf_id'];
                $owner_id = '00530000000uLpq';
            } else {
                // $owner_id = $row['owner_sf_id'];
                $owner_id = '00530000000uLpq';
            }

            $opportunity_name = "QUOTATION " . $row['course_code'] . " " . $row['company'] . " " . $row["city"]; //. " " . show_prvnc_name($row['province']) . " " . show_c_acronym($row['course']);
			
            $opportunityPayload = [
                "name" => $opportunity_name,
                "leadSource" => $row['source'],
                "quoteAmount" => $row['total_cost'],
                "stageName" => 'Prospecting',
                "closeDate" => $exp['expiry'],
                "ownerId" => $owner_id,
                "accountId" => $_REQUEST['sfaid'],
                "contactId" => $_REQUEST['sfcid'],
            ];

            $oppCh = curl_init();
            curl_setopt($oppCh, CURLOPT_URL, $instanceUrl . '/services/apexrest/webadmin/opportunity');
            curl_setopt($oppCh, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($oppCh, CURLOPT_POST, true);
            curl_setopt($oppCh, CURLOPT_HTTPHEADER, [
                "Authorization: Bearer $accessToken",
                "Content-Type: application/json"
            ]);
            curl_setopt($oppCh, CURLOPT_POSTFIELDS, json_encode($opportunityPayload));

            $oppResponse = curl_exec($oppCh);

            if (curl_errno($oppCh)) {
                $err = curl_error($oppCh);
                curl_close($oppCh);
                die("Opportunity create error: " . $err);
            }

            curl_close($oppCh);

            $oppData = json_decode($oppResponse, true);

            $sfoid = '';
            if (isset($oppData['id'])) {
                $sfoid = $oppData['id'];
            } elseif (isset($oppData['opportunityId'])) {
                $sfoid = $oppData['opportunityId'];
            }
            print_r('Opportunity created with ID: ' . $sfoid);

            if ($sfoid == "") {
                echo "<pre>";
                print_r($oppData);
                echo "</pre>";
                die("Opportunity created response received, but opportunity id not found.");
            }

			//mysql_query("update onsite_quotes set sf_opportunity_id = '".$_REQUEST[sfoid]."' where onsite_quote_id = '".$_REQUEST[oid]."'") or die(mysql_error());


		}

		// $records = array();
		// $records[0] = new stdclass();
		// $records[0]->OpportunityId = $_REQUEST[sfoid];
		// $records[0]->ContactId = $_REQUEST[sfcid];
		// $records[0]->IsPrimary = TRUE;

		// $response = $mySforceConnection->create($records, 'OpportunityContactRole');

		// foreach ($response as $i => $result) {
		//     echo $records[$i]->Name . " "
		// 	    . $records[$i]->Phone . " created with id " . $result->id
		// 	    . "<br/>\n";
		//     array_push($ids, $result->id);
		//     $opportunity_id = $result->id;
		// }

        $opportunityRolePayload = [
            "isPrimary" => TRUE,
            "opportunityId" => $_REQUEST['sfoid'],
            "contactId" => $_REQUEST['sfcid'],
        ];

        $oppCh = curl_init();
        curl_setopt($oppCh, CURLOPT_URL, $instanceUrl . '/services/data/v61.0/sobjects/OpportunityContactRole/');
        curl_setopt($oppCh, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($oppCh, CURLOPT_POST, true);
        curl_setopt($oppCh, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer $accessToken",
            "Content-Type: application/json"
        ]);
        curl_setopt($oppCh, CURLOPT_POSTFIELDS, json_encode($opportunityRolePayload));

        $oppResponse = curl_exec($oppCh);

        if (curl_errno($oppCh)) {
            $err = curl_error($oppCh);
            curl_close($oppCh);
            die("Opportunity Contact Role create error: " . $err);
        }

        curl_close($oppCh);

        $oppData = json_decode($oppResponse, true);

        $sfoid = '';
        if (isset($oppData['id'])) {
            $sfoid = $oppData['id'];
        } elseif (isset($oppData['opportunityId'])) {
            $sfoid = $oppData['opportunityId'];
        }
        print_r('Opportunity Contact Role created with ID: ' . $sfoid);

        if ($sfoid == "") {
            echo "<pre>";
            print_r($oppData);
            echo "</pre>";
            die("Opportunity Contact Role created response received, but opportunity id not found.");
        }
    }
}
?>