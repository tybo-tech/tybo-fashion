<?php
require_once 'Company.php';
require_once __DIR__ . '/../common/Auth.php';
// require_once 'Product.php';

class User
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function add(
        $model
    ) {
        if ($this->getByEmail($model->Email) !== null) {
            return "user already exists";
        }
        $model->Password = $this->passwordForStorage(isset($model->Password) ? $model->Password : '');
        $UserId = getUuid($this->conn);
        $UserToken = '';
        $query = "INSERT INTO user(
            UserId,
            CompanyId,
            UserType,
            Name,
            Surname,
            Email,
            PhoneNumber,
            Password,
            Dp,
            AddressLineHome,
            Measurements,
            AddressUrlHome,
            AddressLineWork,
            AddressUrlWork,
            CreateUserId,
            ModifyUserId,
            StatusId,
            UserToken,
            ReferralCode,
            ParentReferralCode,
            AddressLine2,
            BuildingType,
            City,
            CompanyName,
            PostalCode,
            Suburb,
            Metadata
            )
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
        try {
            $stmt = $this->conn->prepare($query);
            if (
                $stmt->execute(
                    array(
                        $UserId,
                        $model->CompanyId,
                        $model->UserType,
                        $model->Name,
                        $model->Surname,
                        $model->Email,
                        $model->PhoneNumber,
                        $model->Password,
                        $model->Dp,
                        $model->AddressLineHome,
                        json_encode($model->Measurements),
                        $model->AddressUrlHome,
                        $model->AddressLineWork,
                        $model->AddressUrlWork,
                        $model->CreateUserId,
                        $model->ModifyUserId,
                        $model->StatusId,
                        $UserToken,
                        $model->ReferralCode,
                        $model->ParentReferralCode,
                        $model->AddressLine2,
                        $model->BuildingType,
                        $model->City,
                        $model->CompanyName,
                        $model->PostalCode,
                        $model->Suburb,
                        json_encode($model->Metadata)
                    )
                )
            ) {
                return $this->getUserById($UserId);
            }
        } catch (Exception $e) {
            return array("ERROR", $e);
        }
    }

    /**
     * Atomically creates a designer (Admin) account together with its shop.
     * Either both the company and the user are created, or neither is.
     *
     * @param object $model Designer details (Name, Email, Password, CompanyName, ...)
     * @return array|string The created user (with Company attached) or an error message.
     */
    public function registerDesigner($model)
    {
        if ($this->getByEmail($model->Email) !== null) {
            return "user already exists";
        }
        $model->Password = $this->passwordForStorage(isset($model->Password) ? $model->Password : '');

        $shopName = !empty($model->CompanyName) ? $model->CompanyName : $model->Name;
        $baseSlug = slugify($shopName);
        if (empty($baseSlug)) {
            $baseSlug = slugify($model->Email);
        }
        if (empty($baseSlug)) {
            $baseSlug = 'shop';
        }

        $this->conn->beginTransaction();
        try {
            // Ensure the shop slug / id is unique before creating the company.
            $slug = $baseSlug;
            $suffix = 2;
            while ($this->companyExists($slug)) {
                $slug = $baseSlug . '-' . $suffix;
                $suffix++;
            }
            $CompanyId = $slug;

            $companyQuery = "INSERT INTO company
            (
            CompanyId,
            Name,
            Slug,
            Dp,
            CompanyType,
            IsDeleted,
            CreateUserId,
            ModifyUserId,
            StatusId)
            VALUES (?,?,?,?,?,?,?,?,?)";
            $companyStmt = $this->conn->prepare($companyQuery);
            $companyStmt->execute(array(
                $CompanyId,
                $shopName,
                $slug,
                $model->Dp ?? '',
                $model->CompanyType ?? 'Fashion',
                0,
                $model->Email,
                $model->Email,
                $model->StatusId ?? 1
            ));

            $UserId = getUuid($this->conn);
            $userQuery = "INSERT INTO user(
            UserId,
            CompanyId,
            UserType,
            Name,
            Surname,
            Email,
            PhoneNumber,
            Password,
            Dp,
            AddressLineHome,
            Measurements,
            AddressUrlHome,
            AddressLineWork,
            AddressUrlWork,
            CreateUserId,
            ModifyUserId,
            StatusId,
            UserToken,
            ReferralCode,
            ParentReferralCode,
            AddressLine2,
            BuildingType,
            City,
            CompanyName,
            PostalCode,
            Suburb,
            Metadata
            )
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
            $userStmt = $this->conn->prepare($userQuery);
            $userStmt->execute(array(
                $UserId,
                $CompanyId,
                'Admin',
                $model->Name,
                $model->Surname ?? '',
                $model->Email,
                $model->PhoneNumber ?? '',
                $model->Password,
                $model->Dp ?? '',
                $model->AddressLineHome ?? '',
                json_encode($model->Measurements ?? []),
                $model->AddressUrlHome ?? '',
                $model->AddressLineWork ?? '',
                $model->AddressUrlWork ?? '',
                $model->Email,
                $model->Email,
                $model->StatusId ?? 1,
                '',
                $model->ReferralCode ?? '',
                $model->ParentReferralCode ?? '',
                $model->AddressLine2 ?? '',
                $model->BuildingType ?? '',
                $model->City ?? '',
                $shopName,
                $model->PostalCode ?? '',
                $model->Suburb ?? '',
                json_encode($model->Metadata ?? new stdClass())
            ));

            $this->conn->commit();

            // getUserById already attaches the freshly created Company.
            return $this->getUserById($UserId);
        } catch (Exception $e) {
            $this->conn->rollBack();
            return array("ERROR", $e->getMessage());
        }
    }

    private function companyExists($slug)
    {
        $query = "SELECT CompanyId FROM company WHERE CompanyId = ? OR Slug = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute(array($slug, $slug));
        return $stmt->rowCount() > 0;
    }

    public function Update(
        $model
    ) {
        $model->Password = $this->passwordForUpdate($model);

        $query = "UPDATE
        user
    SET
    CompanyId = ?,
    UserType = ?,
    Name = ?,
    Surname = ?,
    Email = ?,
    PhoneNumber = ?,
    Password = ?,
    Dp = ?,
    AddressLineHome= ?,
    Measurements= ?,
    AddressUrlHome= ?,
    AddressLineWork= ?,
    AddressUrlWork= ?,
    CreateUserId = ?,
    ModifyUserId = ?,
    StatusId = ?,
    UserToken = COALESCE(?, UserToken),
    ReferralCode = ?,
    ParentReferralCode =?,
    AddressLine2=?,
    BuildingType=?,
    City=?,
    CompanyName=?,
    PostalCode=?,
    Suburb=?,
    Metadata=?,
    ModifyDate = NOW()
    WHERE
    UserId = ?
         ";

        try {
            $stmt = $this->conn->prepare($query);
            if (
                $stmt->execute(
                    array(
                        $model->CompanyId,
                        $model->UserType,
                        $model->Name,
                        $model->Surname,
                        $model->Email,
                        $model->PhoneNumber,
                        $model->Password,
                        $model->Dp,
                        $model->AddressLineHome,
                        json_encode($model->Measurements),
                        $model->AddressUrlHome,
                        $model->AddressLineWork,
                        $model->AddressUrlWork,
                        $model->CreateUserId,
                        $model->ModifyUserId,
                        $model->StatusId,
                        isset($model->UserToken) ? $model->UserToken : null,
                        $model->ReferralCode,
                        $model->ParentReferralCode,
                        $model->AddressLine2,
                        $model->BuildingType,
                        $model->City,
                        $model->CompanyName,
                        $model->PostalCode,
                        $model->Suburb,
                        json_encode($model->Metadata),
                        $model->UserId

                    )
                )
            ) {
                $this->UpdateCustomer($model);
                return $this->getUserById($model->UserId);
            }
        } catch (Exception $e) {
            return array("ERROR", $e);
        }
    }


    public function UpdateCustomer(
        $model
    ) {
        $query = "UPDATE
        customer
    SET
    Name = ?,
    Surname = ?,
    Email = ?,
    PhoneNumber = ?,
    Dp = ?,
    AddressLineHome= ?,
    Measurements= ?,
    Metadata= ?,
    AddressUrlHome= ?,
    AddressLineWork= ?,
    AddressUrlWork= ?,
    BuildingType= ?,
     AddressLine2= ?,
     Suburb= ?,
     City= ?,
     PostalCode= ?,
     CompanyName= ?,
    ModifyUserId = ?,
    ModifyDate = NOW()
    WHERE
    UserId = ?
         ";

        try {
            $stmt = $this->conn->prepare($query);
            if (
                $stmt->execute(
                    array(
                        $model->Name,
                        $model->Surname,
                        $model->Email,
                        $model->PhoneNumber,
                        $model->Dp,
                        $model->AddressLineHome,
                        json_encode($model->Measurements),
                        json_encode($model->Metadata),
                        $model->AddressUrlHome,
                        $model->AddressLineWork,
                        $model->AddressUrlWork,
                        $model->BuildingType,
                        $model->AddressLine2,
                        $model->Suburb,
                        $model->City,
                        $model->PostalCode,
                        $model->CompanyName,
                        $model->ModifyUserId,
                        $model->UserId

                    )
                )
            ) {
                return true;
            }
        } catch (Exception $e) {
            return array("ERROR", $e);
        }
    }


    public function getUserById($UserId)
    {
        if (!isset($UserId)) {
            return null;
        }
        $query = "SELECT * FROM user WHERE UserId =?";

        $stmt = $this->conn->prepare($query);
        $stmt->execute(array($UserId));

        if ($stmt->rowCount()) {
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $result["Measurements"] = json_decode($result["Measurements"]);
            $result["Metadata"] = json_decode($result["Metadata"]);
            $result["Favorites"] = $this->my_favs($result);
            if (!empty($result['CompanyId'])) {
                $company = new Company($this->conn);
                $result['Company'] = $company->GetById($result['CompanyId']);
            }
            return Auth::sanitizeUser($result);
        }
    }
    public function draft_order($UserId)
    {
        if (!isset($UserId)) {
            return null;
        }
        $query = "SELECT * FROM user WHERE JSON_UNQUOTE(JSON_EXTRACT(Metadata, '$.DraftOrderId')) = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->execute(array($UserId));

        if ($stmt->rowCount()) {
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $result["Measurements"] = json_decode($result["Measurements"]);
            $result["Metadata"] = json_decode($result["Metadata"]);
            return Auth::sanitizeUser($result);
        }
    }
    public function getUsers($CompanyId, $UserType)
    {
        if (empty($CompanyId)) {
            return array("ERROR", "Invalid Request, CompanyId is required");
        }
        $query = "SELECT 
        UserId ,
        CompanyId,
        UserType,
        Name,
        Surname,
        Email,
        PhoneNumber
         FROM user WHERE CompanyId ='$CompanyId'";
        if (!empty($UserType)) {
            $query .= " AND UserType = '$UserType' ";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->execute(array());

        if ($stmt->rowCount()) {
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        return [];
    }


    /** Public lookup - never returns credentials or reset tokens. */
    public function getByEmail($Email)
    {
        $user = $this->getRawByEmail($Email);
        if (!$user) {
            return null;
        }
        $user["Measurements"] = json_decode(isset($user["Measurements"]) ? $user["Measurements"] : '');
        $user["Metadata"] = json_decode(isset($user["Metadata"]) ? $user["Metadata"] : '');
        return Auth::sanitizeUser($user);
    }

    /** Internal only: raw row including the credential column. */
    private function getRawByEmail($Email)
    {
        $query = "SELECT * FROM user WHERE Email = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute(array($Email));
        return $stmt->rowCount() ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
    }

    /** Minimal identity payload for password-reset mail (no credentials). */
    public function getBasicByEmail($Email)
    {
        $query = "SELECT UserId, Name, Surname, Email FROM user WHERE Email = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute(array($Email));
        return $stmt->rowCount() ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
    }
    public function getUserByEmailandPassword($email, $password)
    {
        if ((string) $password === '') {
            return 'Invalid Request';
        }
        $row = $this->getRawByEmail($email);
        if (!$row || !Auth::verifyPassword($password, isset($row['Password']) ? $row['Password'] : '')) {
            return 'Invalid Request';
        }
        // Legacy plaintext (or an outdated hash) is upgraded on successful login.
        if (Auth::needsRehash($row['Password'])) {
            $stmt = $this->conn->prepare("UPDATE user SET Password = ? WHERE UserId = ?");
            $stmt->execute(array(Auth::hashPassword($password), $row['UserId']));
        }
        $company = new Company($this->conn);
        if (!empty($row['CompanyId'])) {
            $row['Company'] = $company->GetById($row['CompanyId']);
        }
        $row["Measurements"] = json_decode(isset($row["Measurements"]) ? $row["Measurements"] : '');
        $row["Metadata"] = json_decode(isset($row["Metadata"]) ? $row["Metadata"] : '');
        $row["Favorites"] = $this->my_favs($row);

        return Auth::sanitizeUser($row);
    }
    function my_favs($user)
    {
        $favorites = $user["Metadata"]->Favorites ?? [];
        if (!empty($favorites)) {
            // $product = new ProductQuery($this->conn);
            // return $product->getProductsByIds($favorites);
        }
        return [];
    }


    /**
     * Consumes a single-use password-reset token and stores a hashed password.
     */
    public function UpdatePassword(string $UserToken, string $Password): array
    {
        return Auth::consumePasswordReset($this->conn, $UserToken, $Password);
    }

    /** Authenticated profile password change: verifies the current password. */
    public function UpdatePasswordWithOld(string $Email, string $OldPassword, string $NewPassword): array
    {
        $errors = Auth::passwordErrors($NewPassword);
        if (!empty($errors)) {
            return array('isSuccess' => false, 'message' => implode(' ', $errors));
        }
        $row = $this->getRawByEmail($Email);
        if (!$row || !Auth::verifyPassword($OldPassword, isset($row['Password']) ? $row['Password'] : '')) {
            return array('isSuccess' => false, 'message' => 'Current password is incorrect.');
        }
        $stmt = $this->conn->prepare("UPDATE user SET Password = ?, ModifyDate = NOW() WHERE UserId = ?");
        $ok = $stmt->execute(array(Auth::hashPassword($NewPassword), $row['UserId']));
        return array(
            'isSuccess' => (bool) $ok,
            'message' => $ok ? 'Password updated successfully.' : 'Password could not be updated.',
        );
    }

    private function passwordForStorage($password)
    {
        $password = (string) $password;
        if ($password === '') {
            return '';
        }
        return Auth::isHash($password) ? $password : Auth::hashPassword($password);
    }

    /**
     * Whole-user saves (profile edits) must never wipe the credential:
     * an empty incoming password keeps the stored one, a plaintext one is
     * hashed, and an existing hash is kept as-is.
     */
    private function passwordForUpdate($model)
    {
        $new = isset($model->Password) ? (string) $model->Password : '';
        if ($new !== '') {
            return $this->passwordForStorage($new);
        }
        $stmt = $this->conn->prepare("SELECT Password FROM user WHERE UserId = ? LIMIT 1");
        $stmt->execute(array($model->UserId));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? (string) $row['Password'] : '';
    }


    function updateArrayValue($prop, $oldValue, $newValue)
    {
        // Step 1: Get all users containing the old value in the specified array property
        $users = $this->listUsersByProp($prop, $oldValue);

        if (empty($users)) {
            return "No updates needed"; // Nothing to update
        }

        // Step 2: Loop through users and update the array
        foreach ($users as &$user) {
            // Ensure we only decode if it's a string
            if (is_string($user[$prop])) {
                $user[$prop] = json_decode($user[$prop], true);
            }

            // Step 3: Update the array with the new value
            foreach ($user[$prop] as &$currentValue) {
                if ($currentValue['Name'] === $oldValue) { // Use associative array notation
                    $currentValue['Name'] = $newValue;
                    break; // Stop searching after updating
                }
            }

            // Step 4: Re-encode the array back to JSON (for debugging)
            $user[$prop] = json_encode($user[$prop]);

            // Step 5: Update the user record in the database
            $query = "UPDATE user SET $prop = ? WHERE UserId = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$user[$prop], $user['UserId']]);

        }

        return "Updated $prop from $oldValue to $newValue for " . count($users) . " users";
    }

    function listUsersByProp($prop, $value = 'Waist to desired pants length')
    {
        // Validate property against an allowed list
        $allowedProps = ['Measurements']; // Example properties
        if (!in_array($prop, $allowedProps)) {
            throw new InvalidArgumentException("Invalid property name");
        }

        $query = "SELECT UserId, Name, $prop FROM user WHERE JSON_LENGTH($prop) > 0";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $results = [];

            foreach ($items as &$item) {
                $item[$prop] = json_decode($item[$prop], true);
                $decodedMeasurements = $item[$prop];

                // Ensure it's a valid array before proceeding
                if (is_array($decodedMeasurements)) {
                    foreach ($decodedMeasurements as $measurement) {
                        if (isset($measurement['Name']) && $measurement['Name'] === $value) {
                            $results[] = $item;
                            break; // No need to check further, already found a match
                        }
                    }
                }
            }
            return $results;
        }
        return []; // Return an empty array if no items found
    }


}
