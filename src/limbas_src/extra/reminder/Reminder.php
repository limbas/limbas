<?php

namespace Limbas\extra\reminder;


use DateTime;
use Limbas\extra\mail\LmbMail;
use Limbas\lib\db\Database;
use Limbas\lib\LimbasModel;
use Symfony\Component\HttpKernel\Exception\HttpException;

class Reminder extends LimbasModel
{
    protected static string $tableName = 'LMB_REMINDER';
    protected static string $tableNameGroup = 'LMB_REMINDER_GROUP';

    private int $id;

    private function __construct(
        public int      $tableId,
        public ?int     $dataId,
        public DateTime $deadline,
        public ?string  $description,
        public ?int     $fromUser = null,
        public ?string  $content = '',
        public ?int     $category = 0,
        public ?int     $workflowInstance = 0,
        public ?int     $formId = 0,
        public ?int     $multitenantId = 0,
        public ?int     $owner = 0,
    )
    {
        global $session;
        $this->id = 0;
        if ($this->fromUser == null) {
            $this->fromUser = parse_db_int($session["user_id"]);
        }
    }

    public static function get(int $id): Reminder|null
    {
        $output = self::all(['ID' => $id]);
        if (empty($output)) {
            return null;
        }

        return $output[0];
    }

    public static function all(array $where = [], ?int $category = null, ?int $tableId = null, ?int $dataId = null, bool $valid = false, ?int $userId = null, ?array $filter = null): array
    {
        global $gtab;

        $whereFields = [];
        foreach ($where as $field => $value) {
            if ($value === null) {
                $whereFields[] = strtoupper($field) . ' IS ' . LMB_DBDEF_NULL;
            } else {
                $whereFields[] = strtoupper($field) . ' = ' . $value;
            }
        }

        $whereFields = array_merge($whereFields, self::getReminderWhereFilter($category, $tableId, $dataId, $valid, $userId, $filter));
        $whereFields = implode(' AND ', $whereFields);
        if($whereFields){
            $whereFields = 'WHERE '.$whereFields;
        }else{
            return array();
        }

        $sqlquery = <<<SQL
            SELECT DISTINCT
                LMB_REMINDER.ID,
                LMB_REMINDER.FRIST,
                LMB_REMINDER.DESCRIPTION,
                LMB_REMINDER.CONTENT,
                LMB_REMINDER.TAB_ID,
                LMB_REMINDER.DAT_ID,
                LMB_REMINDER.FORM_ID,
                LMB_REMINDER.WFL_INST,
                LMB_REMINDER.CATEGORY,
                LMB_REMINDER.FROMUSER,
                LMB_REMINDER_GROUP.USER_ID
            FROM LMB_REMINDER,LMB_REMINDER_GROUP
            $whereFields 
            ORDER BY LMB_REMINDER.TAB_ID,LMB_REMINDER.FRIST
        SQL;

        $rs = Database::query($sqlquery);

        $output = [];

        while (lmbdb_fetch_row($rs)) {
            $deadline = new DateTime();
            $deadline->setTimestamp(get_stamp(lmbdb_result($rs, 'FRIST')));
            $remtab = lmbdb_result($rs, "TAB_ID");

            // permission on table
            if(!$gtab['tab_id'][$remtab]){
                continue;
            }

            $reminder = new self(
                intval($remtab),
                intval(lmbdb_result($rs, 'DAT_ID')),
                $deadline,
                lmbdb_result($rs, 'DESCRIPTION'),
                intval(lmbdb_result($rs, 'FROMUSER')) ?: null,
                lmbdb_result($rs, 'CONTENT') ?: '',
                intval(lmbdb_result($rs, 'CATEGORY')) ?: 0,
                intval(lmbdb_result($rs, 'WFL_INST')) ?: 0,
                intval(lmbdb_result($rs, 'FORM_ID')) ?: 0,
                intval(lmbdb_result($rs, 'LMB_MID')) ?: 0,
                intval(lmbdb_result($rs, 'USER_ID')) ?: 0,
            );

            $reminder->id = intval(lmbdb_result($rs, 'ID'));

            $output[] = $reminder;
        }

        return $output;
    }

    public static function allLegacy(?int $category = null, ?int $tableId = null, ?int $dataId = null, ?int $wflInst = null, ?bool $valid = false, ?int $userId = null): array {
        if ($valid === null) {
            $valid = false;
        }

        $whereArgs = $wflInst && $category ? ['LMB_REMINDER.WFL_INST' => parse_db_int($wflInst)] : [];

        $reminderObjects = self::all($whereArgs, $category, $tableId, $dataId, $valid, $userId);

        $reminderArrays = [
            "id" => [],
            "validdate" => [],
            "desc" => [],
            "content" => [],
            "tab_id" => [],
            "dat_id" => [],
            "form_id" => [],
            "wfl_inst" => [],
            "category" => [],
            "fromuser" => [],
            "owner" => [],
        ];

        foreach ($reminderObjects as $reminderObject) {
            $id = $reminderObject->id;
            $reminderArrays["id"][$id] = $id;
            $reminderArrays["validdate"][$id] = $reminderObject->getDeadlineTimezoned();
            $reminderArrays["desc"][$id] = $reminderObject->description;
            $reminderArrays["content"][$id] = $reminderObject->content;
            $reminderArrays["tab_id"][$id] = $reminderObject->tableId;
            $reminderArrays["dat_id"][$id] = $reminderObject->dataId;
            $reminderArrays["form_id"][$id] = $reminderObject->formId;
            $reminderArrays["wfl_inst"][$id] = $reminderObject->workflowInstance;
            $reminderArrays["category"][$id] = $reminderObject->category;
            $reminderArrays["fromuser"][$id] = $reminderObject->fromUser;
            $reminderArrays["owner"][$id] = $reminderObject->owner;
        }

        return $reminderArrays;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function toArray(): array {
        return get_object_vars($this);
    }

    public function update(): bool
    {
        self::checkPermission($this->id, null,'update');

        # updateable fields, maybe change this
        $data = [
            'tab_id' => $this->tableId,
            'dat_id' => $this->dataId,
            'frist' => $this->preparedDeadline(),
            'description' => $this->description,
            'content' => $this->content,
            'category' => $this->category,
            'wfl_inst' => $this->workflowInstance,
            'form_id' => $this->formId,
        ];

        return Database::update(self::$tableName, $data, ['ID' => $this->id]);
    }

    public static function convertLegacyUsergroupArray(mixed $userOrGroupArray): array
    {
        if (is_array($userOrGroupArray)) {
            $touser = $userOrGroupArray;
        } elseif ($userOrGroupArray) {
            $touser = explode(";", $userOrGroupArray);
        } else {
            $touser = [];
        }

        $newUserOrGroupArray = [];

        foreach ($touser as $to) {
            if ($to) {
                $to = explode("_", $to);
                if ($to[1] == "u" and is_numeric($to[0])) {
                    $newUserOrGroupArray[] = ['type' => 'user', 'id' => $to[0]];
                } elseif ($to[1] == "g" and is_numeric($to[0])) {
                    $newUserOrGroupArray[] = ['type' => 'group', 'id' => $to[0]];
                }
            }
        }

        return $newUserOrGroupArray;
    }

    private function preparedDeadline(): string
    {
        return convert_stamp($this->deadline->getTimestamp());
    }

    public function getDeadlineTimezoned(): string
    {
        return stampToDate($this->deadline->getTimestamp(), 0);
    }

    /**
     * Creates and persists one or more reminders.
     *
     * Groupbased category   -> one reminder row, referenced by all group/user links.
     * Non-groupbased        -> one reminder row per resolved user.
     *
     * @param array $userOrGroupArray  list of ['type' => 'user'|'group', 'id' => int]
     * @return Reminder[]|null  created reminders on success (possibly empty), null on DB failure
     */
    public static function create(
        int      $tableId,
        ?int     $dataId,
        DateTime $deadline,
        ?string  $description,
        ?int     $fromUser = null,
        ?string  $content = '',
        int      $category = 0,
        int      $workflowInstance = 0,
        int      $formId = 0,
        array    $userOrGroupArray = [],
        bool     $sendMail = false,
    ): ?array
    {
        global $gfield;
        global $userdat;
        global $greminder;
        global $umgvar;
        global $lmmultitenants;
        global $session;
        global $gtab;
        global $lang;

        require_once COREPATH . 'gtab/gtab.lib';

        if ($fromUser === null) {
            $fromUser = parse_db_int($session['user_id']);
        }

        # check if category/default category is groupbased
        $isGroupbased = false;
        $gtabid_reminder = 0;
        if ($category) {
            if ($greminder["argresult_id"][$category]) {
                $gtabid_reminder = $greminder["argresult_id"][$category];
            }
            if ($greminder[$gtabid_reminder]["groupbased"][$category]) {
                $isGroupbased = true;
            }
        }

        $multitenantId = null;
        $multitenantIdTranslated = null;

        $gfieldTable = $gfield[$tableId];
        if ((!$content and $gfieldTable["mainfield"]) or $umgvar['multitenant']) {
            require_once(COREPATH . 'gtab/gtab_type_erg.lib');
            $onlyfield = 'ID';
            $ffieldid = null;
            if ($gfieldTable["mainfield"]) {
                $ffieldid = $gfieldTable["mainfield"];
                $onlyfield = [
                    $tableId => [$tableId => $ffieldid]
                ];
            }
            $gresult = get_gresult($tableId, 1, null, null, null, $onlyfield, $dataId);
            if ($ffieldid) {
                $fname = "cftyp_" . $gfieldTable["funcid"][$ffieldid];
                $content = $fname(0, $ffieldid, $tableId, 3, $gresult, 0);
            }

            // multitenant
            $multitenantId = $gresult[$tableId]['MID'][0];
            $multitenantIdTranslated = $lmmultitenants['translate'][$multitenantId];
        }

        $grouplist = [];
        $userlist = [];
        $maillist = [];

        if (count($userOrGroupArray) === 0) {
            $currentUserId = $session['user_id'];
            $userOrGroupArray[] = ['type' => 'user', 'id' => $currentUserId, 'name' => $userdat["bezeichnung"][$currentUserId]];
        }

        $isNotCorrectMultitenant = function ($userId) use ($session, $multitenantIdTranslated, $userdat) {
            return
                $session['multitenant'] &&
                $multitenantIdTranslated &&
                !in_array($multitenantIdTranslated, $userdat["multitenant"][$userId]);
        };

        foreach ($userOrGroupArray as $userOrGroup) {
            switch ($userOrGroup['type']) {
                case 'user':
                    if ($isNotCorrectMultitenant($userOrGroup['id'])) {
                        break;
                    }
                    $userlist[] = $userOrGroup['id'];
                    $maillist[] = $userOrGroup['id'];
                    break;
                case 'group':
                    foreach ($userdat["userid"] as $userId => $userValue) {
                        // filter hidden user
                        if ($userdat["hidden"][$userId]) {
                            continue;
                        }

                        // filter multitenants
                        if ($isNotCorrectMultitenant($userId)) {
                            continue;
                        }

                        $subgroup = explode(",", $userdat["subgroup"][$userId]);
                        if (in_array($userOrGroup['id'], $subgroup)) {
                            # todo check why userValue, not userId
                            $maillist[] = $userValue;
                        }
                    }
                    # if not groupbased, put every member of group onto the userlist
                    if ($isGroupbased) {
                        $grouplist[] = $userOrGroup['id'];
                    } else {
                        $userlist = $maillist;
                    }
                    break;
            }
        }

        $preparedDeadline = convert_stamp($deadline->getTimestamp());

        $data = [
            'TAB_ID' => parse_db_int($tableId),
            'DAT_ID' => parse_db_int($dataId),
            'FRIST' => parse_db_string($preparedDeadline),
            'DESCRIPTION' => parse_db_string($description),
            'FROMUSER' => parse_db_int($fromUser),
            'CONTENT' => parse_db_string($content),
            'CATEGORY' => parse_db_int($category),
            'WFL_INST' => parse_db_int($workflowInstance),
            'FORM_ID' => parse_db_int($formId),
            'LMB_MID' => parse_db_int($multitenantId),
        ];

        /** @var Reminder[] $createdReminders */
        $createdReminders = [];

        lmb_StartTransaction();

        # if reminder is groupbased, only create one reminder, and every user/group references that transaction, otherwise, create a reminder for each user and user in group
        if ($isGroupbased) {
            $data['ID'] = next_db_id(self::$tableName, 'ID', 1);
            if (!Database::insert(self::$tableName, $data)) {
                lmb_EndTransaction(false);
                return null;
            }
            $createdReminders[] = self::fromRow(
                $data['ID'], $tableId, $dataId, $deadline, $description,
                $fromUser, $content, $category, $workflowInstance, $formId, $multitenantId
            );
        }

        foreach ($userlist as $userId) {
            if (!$isGroupbased) {
                $data['ID'] = next_db_id(self::$tableName, 'ID', 1);
                if (!Database::insert(self::$tableName, $data)) {
                    lmb_EndTransaction(false);
                    return null;
                }
                $createdReminders[] = self::fromRow(
                    $data['ID'], $tableId, $dataId, $deadline, $description,
                    $fromUser, $content, $category, $workflowInstance, $formId, $multitenantId
                );
            }

            if (!Database::insert(self::$tableNameGroup, [
                'reminder_id' => $data['ID'],
                'user_id' => $userId,
            ])) {
                lmb_EndTransaction(false);
                return null;
            }
        }

        foreach ($grouplist as $groupId) {
            if (!Database::insert(self::$tableNameGroup, [
                'reminder_id' => $data['ID'],
                'group_id' => $groupId,
            ])) {
                lmb_EndTransaction(false);
                return null;
            }
        }

        if ($sendMail) {
            # if not standard category
            $mailHeader = match ($category !== 0) {
                true => $greminder[$gtabid_reminder]['name'][$category],
                false => $gtab['desc'][$tableId],
            };

            foreach ($maillist as $userId) {
                if (!$userdat['email'][$userId]) {
                    continue;
                }

                if ($greminder[$gtabid_reminder]["message"][$category]) {
                    $formatFunction = $greminder[$gtabid_reminder]['message'][0];
                    $message = $formatFunction (
                        $userId,
                        $tableId,
                        $dataId,
                        $category,
                        $preparedDeadline,
                        $description,
                        $content,
                        $workflowInstance
                    );
                } else {
                    $message = self::getDefaultMail($userId, $mailHeader, $description, $content);
                }

                $lmbMail = new LmbMail();
                $lmbMail->sendFromDefault(
                    $userdat["email"][$userId],
                    "Limbas - $lang[425] für $description {$greminder[$gtabid_reminder]['name'][$category]}",
                    $message
                );
            }
        }

        lmb_EndTransaction(true);
        return $createdReminders;
    }

    private static function fromRow(
        int      $id,
        int      $tableId,
        ?int     $dataId,
        DateTime $deadline,
        ?string  $description,
        ?int     $fromUser,
        ?string  $content,
        int      $category,
        int      $workflowInstance,
        int      $formId,
        ?int     $multitenantId,
    ): self
    {
        $reminder = new self(
            $tableId,
            $dataId,
            $deadline,
            $description,
            $fromUser ?: null,
            $content ?: '',
            $category ?: 0,
            $workflowInstance ?: 0,
            $formId ?: 0,
            $multitenantId ?: 0,
        );
        $reminder->id = $id;
        return $reminder;
    }

    private static function getDefaultMail(int $userId, string $mailHeader, ?string $description, ?string $content): string
    {
        global $userdat, $session, $umgvar;

        $messageDescription = $description ?: $description . '<br><br>';

        return <<<HTML
            <br><br>
            hallo {$userdat['bezeichnung'][$userId]}<br><br>
            {$session['vorname']} {$session['name']} sent you a $mailHeader - reminder for:<br>
            <i>
                <b>
                    <a href=\"{$umgvar['url']}/main.php?action=\"> $content </a>
                </b>
            </i>
            <br><br><br>
            $messageDescription
            -------------------------------------------------------------------------------------<br>
            This is an automatically generated email, please do not reply!<br>
            -------------------------------------------------------------------------------------<br>
            <br><br>
         HTML;
    }

    public static function sendAllCronMails(): void {
        global $userdat;

        $lmbMail = new LmbMail();
        $userIds = $userdat['userid'];

        foreach ($userIds as $userId) {
            if ($mail = Reminder::getCronMail($userId)) {
                $lmbMail->sendFromDefault(...$mail);
            }
        }
    }

    private static function getCronMail($userId): array {
        global $userdat;

        $reminders = Reminder::all(valid: true, userId: $userId);
        $reminderLines = implode("", array_map(fn(Reminder $reminder) => $reminder->getCronMailLine(), $reminders));
        $reminderCount = count($reminders);

        if ($reminderCount < 1) {
            return [];
        }

        $reminderTitle = $reminderCount > 1 ? "open Reminders" : "an open Reminder";

        $to = $userdat['email'][$userId];

        if (!$to) {
            return [];
        }

        $subject = "You have $reminderTitle";
        $message = <<<HTML
        Hello {$userdat['bezeichnung'][$userId]}<br><br>
        You have $reminderTitle:<br><br>
        $reminderLines
        <br>
        -------------------------------------------------------------------------------------<br>
        This is an automatically generated email, please do not reply!<br>
        -------------------------------------------------------------------------------------<br>
        HTML;

        return [
            'to' => $to,
            'subject' => $subject,
            'message' => $message,
        ];
    }

    private function getCronMailLine(): string
    {
        global $userdat;
        global $gtab;
        global $umgvar;

        $fromName = $this->fromUser ? "{$userdat['vorname'][$this->fromUser]} {$userdat['vorname'][$this->fromUser]}" : "Someone";
        $deadline = $this->preparedDeadline();
        $description = $this->description ? strip_tags($this->description) : '<i>Without description</i>';
        $tableId = $this->tableId;
        $content = $this->content ? " content: $this->content" : '';
        $table = $gtab['desc'][$tableId];

        $description = preg_replace('/\s+/', ' ', $description);

        if ($url = $umgvar['url']) {
            $description = "<a TARGET=\"main\" HREF=\"$url/?action=gtab_change&gtabid=$tableId&ID=$this->dataId&form_id=$this->formId&wfl_id=$this->workflowInstance\" style=\"color:green\">$description</a>";
        }

        return <<<HTML
            From $fromName at $deadline in table $table$content: $description<br>
        HTML . "\n";
    }

    public static function getReminderWhereFilter(?int $category = null, ?int $tableId = null, ?int $dataId = null, ?bool $valid = false, $userId = null, ?array $filter = null, ?int $reminderId = null): array
    {
        global $session;
        global $lmmultitenants;
        global $greminder;
        global $gtab;
        global $userdat;

        $userId_ = $userId;

        [$userId, $subGroups, $useMultitenant] = $userId ? [$userId, explode(',',$userdat["subgroup"][$userId]), true] : [$session['user_id'], $session["subgroup"], true];

        $where = [];
        $userIds[] = $userId;
        // get table from category
        $rgtabid = $greminder["argresult_id"][$category];
        if($userId_ !== -1) { // ignore user permission
            if ($category or $category === 0) {
                if (!$userId_) {
                    $sqlquery = "SELECT DISTINCT OWNER FROM LMB_REMINDER_SHARED WHERE (USER_ID = " . $session['user_id'] . " OR GROUP_ID IN (" . implode(",", $session["subgroup"]) . ")) AND REMINDER_ID = $category";
                    $rs = Database::query($sqlquery);
                    while (lmbdb_fetch_row($rs)) {
                        $userIds[] = lmbdb_result($rs, "OWNER");
                    }
                }
                $sharedUserFilter[] = "(LMB_REMINDER_GROUP.USER_ID IN (" . implode(",", $userIds) . ")) ";
            } else {
                if (!$userId_) {
                    $sqlquery = "SELECT DISTINCT OWNER,REMINDER_ID FROM LMB_REMINDER_SHARED WHERE (USER_ID = " . $session['user_id'] . " OR GROUP_ID IN (" . implode(",", $session["subgroup"]) . "))";
                    $rs = Database::query($sqlquery);
                    while (lmbdb_fetch_row($rs)) {
                        $userIds_[lmbdb_result($rs, "REMINDER_ID")][] = lmbdb_result($rs, "OWNER");
                    }
                }

                $sharedUserFilter[] = "(LMB_REMINDER_GROUP.USER_ID IN (" . implode(",", $userIds) . "))";
                foreach ($userIds_ as $category_ => $owners) {
                    $sharedUserFilter[] = "(LMB_REMINDER_GROUP.USER_ID IN (" . implode(",", $owners) . ") AND LMB_REMINDER.CATEGORY = $category_) ";
                }
            }
        }


        // multitenat
        $sessionMultitenantId = $lmmultitenants['mid'][$session['mid']];
        if ($sessionMultitenantId && $useMultitenant) {
            // table based
            if ($rgtabid) {
                if ($gtab["multitenant"][$rgtabid]) {
                    $where[] = 'LMB_REMINDER.LMB_MID = ' . parse_db_int($sessionMultitenantId);
                }
                // table independent
            } else {
                $where[] = '(LMB_REMINDER.LMB_MID = ' . parse_db_int($sessionMultitenantId) . ' OR LMB_REMINDER.LMB_MID = 0)';
            }
        }

        $where[] = "LMB_REMINDER.ID = LMB_REMINDER_GROUP.REMINDER_ID";




        // ---------- permission user grop filter ----------

            // filter explicitly GruppenID
        if ($filter['reminder_group'][$category]) {
            $where[] = "LMB_REMINDER_GROUP.GROUP_ID = " . parse_db_int($filter['reminder_group'][$category]);
            // filter explicitly UserID
        } else if ($filter['reminder_user'][$category]) {
            $where[] = "LMB_REMINDER_GROUP.USER_ID = " . parse_db_int($filter['reminder_user'][$category]);
            // default
        } elseif($subGroups && $sharedUserFilter) {
            $where[] = "(LMB_REMINDER_GROUP.GROUP_ID IN (" . implode(",", $subGroups) . ") OR ".implode(" OR ", $sharedUserFilter)." )";
        }


        if($reminderId){
            $where[] = "LMB_REMINDER.ID = ".$reminderId;
            return $where;
        }

        // filter explicitly from user
        if($filter['reminder_create'][$category]){
            if(is_numeric($filter['reminder_create'][$category])){
                $where[] = "LMB_REMINDER.FROMUSER = ".parse_db_int($filter['reminder_create'][$category]);
            }else{
                $where[] = "LMB_REMINDER.FROMUSER IN (SELECT LMB_USERDB.ID FROM LMB_USERDB WHERE LOWER(LMB_USERDB.VORNAME".LMB_DBFUNC_CONCAT."' '".LMB_DBFUNC_CONCAT."LMB_USERDB.NAME) LIKE '%".lmb_strtolower(parse_db_string($filter['reminder_create'][$category],30))."%')";
            }
        }


        // ----------  date filter ----------

        // after explicitly date
        if($filter['reminder_from'][$category] AND $d=convert_date($filter['reminder_from'][$category])){
            $where[] = "LMB_REMINDER.FRIST >= '$d'";
        }

            // filter exact explicitly date
        if($filter['reminder_date'][$category]){
            if(lmb_substr($filter['reminder_date'][$category],0,1) == '<' OR lmb_substr($filter['reminder_date'][$category],0,1) == '>'){
                $where[] = "LMB_REMINDER.FRIST ".lmb_substr($filter['reminder_date'][$category],0,1)." '".trim(convert_date(substr($filter['reminder_date'][$category],1)))."'";
            }else{
                $where[] = "LMB_REMINDER.FRIST = '".convert_date($filter['reminder_date'][$category])."'";
            }
            // filter before explicitly date
        }elseif($filter['reminder_to'][$category] AND $d=convert_date($filter['reminder_to'][$category])){
            $where[] = "LMB_REMINDER.FRIST <= '$d'";

            // default date valid
        }elseif($valid){
            $where[] = "LMB_REMINDER.FRIST <= ".LMB_DBDEF_TIMESTAMP;
        }

        // ----------  category filter ----------

            // category
        if ((($category && $greminder[$rgtabid]["name"][$category]) || $category === '0')) {
            $where[] = "LMB_REMINDER.CATEGORY = " . parse_db_int($category);
            // default reminder
        } elseif ($category === 0) {
            $where[] = "LMB_REMINDER.CATEGORY = 0";
        }

        if ($tableId) {
            $where[] = "LMB_REMINDER.TAB_ID = " . parse_db_int($tableId);
        }

        if ($dataId) {
            $where[] = "LMB_REMINDER.DAT_ID = " . parse_db_int($dataId);
        }

        return $where;
    }

    /**
     * @param int $reminderId
     * @param int|null $userId
     * @param string $type
     * @throws HttpException
     */
    public function checkPermission(int $reminderId, ?int $userId, string $type): void
    {
        global $session;
        global $lang;
        global $userdat;

        $where = implode(' AND ',self::getReminderWhereFilter(userId: $userId, reminderId: $reminderId));

        if($userId) {
            $subgroup = trim($userdat["subgroup"][$userId],',');
        }else{
            $userId = $session['user_id'];
            $subgroup = implode(",",$session["subgroup"]);
        }

        $sqlquery = "SELECT 
        LMB_REMINDER.ID,
        LMB_REMINDER_GROUP.USER_ID,
        LMB_REMINDER_GROUP.GROUP_ID,
        LMB_REMINDER_SHARED.USER_ID AS SHARED_USER_ID,
        LMB_REMINDER_SHARED.GROUP_ID AS SHARED_GROUP_ID
        FROM LMB_REMINDER_GROUP, LMB_REMINDER
        LEFT OUTER JOIN LMB_REMINDER_SHARED ON (
        LMB_REMINDER.CATEGORY = LMB_REMINDER_SHARED.REMINDER_ID
        AND (LMB_REMINDER_SHARED.USER_ID = $userId OR LMB_REMINDER_SHARED.GROUP_ID IN (" .$subgroup. ")) ";
        $sqlquery .= $type == 'delete' ? ' AND LMB_REMINDER_SHARED.DEL = '.LMB_DBDEF_TRUE : '';
        $sqlquery .= $type == 'edit' ? ' AND LMB_REMINDER_SHARED.EDIT = '.LMB_DBDEF_TRUE : '';
        $sqlquery .= ") 
        WHERE 
        $where ";

        $rs = Database::query($sqlquery);
        if (lmbdb_fetch_row($rs)) {
            if(lmbdb_result($rs, "USER_ID") == $userId
                || in_array( lmbdb_result($rs, "GROUP_ID"),$session["subgroup"])
                || lmbdb_result($rs, "SHARED_USER_ID")
                || lmbdb_result($rs, "SHARED_GROUP_ID")){
                return;
            }
        }

        abort(403, 'reminder: permission denied - ' . $lang[114]);
    }

    /**
     * @param int|null $reminderOwner
     * @return bool
     * @throws HttpException
     */
    public function delete(?int $reminderOwner=null): bool
    {
        self::checkPermission($this->id, $reminderOwner, 'delete');

        $whereFields = self::getReminderWhereFilter($this->category, $this->tableId, $this->dataId);
        if ($this->workflowInstance) {
            $whereFields[] = "LMB_REMINDER.WFL_INST = " . parse_db_int($this->workflowInstance);
        }
        if ($this->id) {
            $whereFields[] = "LMB_REMINDER.ID = " . parse_db_int($this->id);
        }
        $whereFields = implode(' AND ', $whereFields);

        if($whereFields){
            $sqlquery = <<<SQL
                DELETE 
                FROM LMB_REMINDER 
                WHERE ID 
                IN (
                    SELECT DISTINCT LMB_REMINDER.ID 
                      FROM LMB_REMINDER,LMB_REMINDER_GROUP 
                      WHERE $whereFields
                  )
            SQL;
            $rs = Database::query($sqlquery);
        }

        return (bool)$rs;
    }

    public static function deleteByFilter($reminderId, $tableId=null, $category=null, $dataId=null, $workflowInstance=null, $valid=null): bool {
        global $greminder;
        $sql = array();

        if(!isset($category) && $reminderId){
            $sqlquery = "SELECT CATEGORY FROM LMB_REMINDER WHERE ID = $reminderId";
            $rs = Database::query($sqlquery);
            $category = parse_db_int(lmbdb_result($rs, 'CATEGORY'));
        }

        # check if is category
        if($category){
            $gtabid_reminder = 0;
            if($greminder["argresult_id"][$category]){
                $gtabid_reminder = $greminder["argresult_id"][$category];
            }
            if($greminder[$gtabid_reminder]["groupbased"][$category]){
                $groupbased = 1;
            }
        }

        // filter
        $reminderWhereFilter = Reminder::getReminderWhereFilter($category, $tableId, $dataId, $valid);
        $sql = array_merge($sql, $reminderWhereFilter);

        if($workflowInstance){$sql[] = "LMB_REMINDER.WFL_INST = ".parse_db_int($workflowInstance);}
        if($reminderId){$sql[] = "LMB_REMINDER.ID = ".parse_db_int($reminderId);}

        $where = implode(" AND ",$sql);

        // LMB_REMINDER_GROUP deleted from foreign key
        $sqlquery = "DELETE FROM LMB_REMINDER WHERE ID IN (SELECT DISTINCT LMB_REMINDER.ID FROM LMB_REMINDER,LMB_REMINDER_GROUP WHERE " . $where . ")";
        $rs = Database::query($sqlquery);
        return (bool) $rs;
    }

    public static function countPerCategory(int $category): int
    {
        $where = self::getReminderWhereFilter(parse_db_int($category), valid: true);
        $where = implode(' AND ', $where);

        $sqlquery = <<<SQL
            SELECT COUNT(*) AS COUNT
            FROM LMB_REMINDER 
            WHERE ID 
                      IN (
                          SELECT DISTINCT LMB_REMINDER.ID 
                          FROM LMB_REMINDER,LMB_REMINDER_GROUP 
                          WHERE $where
                      )
        SQL;
        $result = Database::query($sqlquery);

        if (!$result) {
            return 0;
        }
        if (lmbdb_fetch_row($result)) {
            return lmbdb_result($result, 'COUNT');
        }
        return 0;
    }

    public function save(): bool
    {
        if (!$this->id) {
            return false;
        }
        return $this->update();
    }
}
