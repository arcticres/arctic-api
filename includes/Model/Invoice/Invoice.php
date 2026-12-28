<?php

namespace Arctic\Model\Invoice;

use Arctic\Api;
use Arctic\Method\Method;
use Arctic\Model;

class _MethodRefresh extends Method
{
    public function __construct() {
        parent::__construct( self::TYPE_EXISTING_MODEL , Api::METHOD_POST , 'refresh' );
    }

    /**
     * @param array $response
     * @return Model
     */
    protected function _parseResponse( $response ) {
        // reload model data
        $this->_model->fillExistingData( $this->_model->getID()  , $response );
        // update cache if an ID was returned
        if ($id = $this->_model->getID()) {
            Api::getInstance()->getCacheManager()->set($id, $response, $this->_model_class);
        }
        return $this->_model;
    }
}
class _MethodPdf extends Method
{
    public function __construct() {
        parent::__construct( self::TYPE_EXISTING_MODEL , Api::METHOD_GET , 'pdf' );
    }
    /**
     * @param array $response
     * @return array
     */
    protected function _parseResponse( $response ) {
        return $response;
    }
}
/**
 * Class Invoice
 * @property int $businessgroupid
 * @property-read int $id
 * @property int $personid The person the invoice is for.
 * @property-read string $totalcost An amount as text with two decimal places, for example `25.00`. Worked out from the items.
 * @property-read string $balancedue An amount as text with two decimal places, for example `25.00`. Worked out from the items and transactions.
 * @property string $nextpaymentamount An amount as text with two decimal places, for example `25.00`.
 * @property string|null $nextpaymentdueon A date, `YYYY-MM-DD`.
 * @property-read bool $hidden
 * @property bool $irreconcilable
 * @property bool $archived
 * @property int $paymentplanid
 * @property int $cancellationpolicyid
 * @property string $note
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 * @property \Arctic\Model\Person\Person $person
 * @property Group[] $groups
 * @property Item[] $items
 * @property Transaction[] $transactions
 * @method refresh()
 * @method email(int $templateid=null,bool $outbox=false)
 * @method array emailTemplates() List the email templates that can be sent with email().
 * @method pdf()
 */
class Invoice extends Model
{
    public static function getApiPath() {
        return 'invoice';
    }

    public function __construct() {
        parent::__construct();

        $this->_addSingleReference('person', 'Arctic\Model\Person\Person', array('personid'=>'id'));
        $this->_addMultipleReference('groups', __NAMESPACE__ . '\Group', 'group', array('id'=>'invoiceid'));
        $this->_addMultipleReference('items', __NAMESPACE__ . '\Item', 'item', array('id'=>'invoiceid'));
        $this->_addMultipleReference('transactions', __NAMESPACE__ . '\Transaction', 'transaction', array('id'=>'invoiceid'));
    }

    protected static function _mapMethod( $method ) {
        // invoice specific method: refresh()
        if ( $method === 'refresh' ) {
            return new _MethodRefresh();
        }

        // invoice specific method: email($templateid=null, $outbox=false)
        if ( $method === 'email' ) {
            return new Method(Method::TYPE_EXISTING_MODEL, Api::METHOD_POST, 'email', array('templateid' , 'outbox'));
        }

        // invoice specific method: emailTemplates()
        if ( $method === 'emailTemplates' ) {
            return new \Arctic\Method\EmailTemplates();
        }

        // invoice specific method: pdf()
        if ( $method === 'pdf' ) {
            return new _MethodPdf();
        }

        return parent::_mapMethod($method);
    }
}
