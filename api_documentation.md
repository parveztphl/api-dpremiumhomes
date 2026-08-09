# API Documentation

This document outlines all the available API endpoints, their controllers, and the expected request payload data (where applicable).

## AgoraController

### `POST` /api/admin/agora/end
- **Action:** `App\Http\Controllers\AgoraController@endStream`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `POST` /api/admin/agora/start
- **Action:** `App\Http\Controllers\AgoraController@startStream`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `GET|HEAD` /api/admin/agora/token
- **Action:** `App\Http\Controllers\AgoraController@getAdminToken`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`

### `GET|HEAD` /api/agora/status
- **Action:** `App\Http\Controllers\AgoraController@getStatus`
- **Middleware:** `api`

### `GET|HEAD` /api/agora/token
- **Action:** `App\Http\Controllers\AgoraController@getToken`
- **Middleware:** `api`

## AuctionController

### `GET|HEAD` /api/admin/auctions
- **Action:** `App\Http\Controllers\AuctionController@adminGetAllAuctions`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`

### `GET|HEAD` /api/admin/auctions/winners
- **Action:** `App\Http\Controllers\AuctionController@adminGetWinners`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`

### `POST` /api/admin/auctions/{id}/close
- **Action:** `App\Http\Controllers\AuctionController@closeAuction`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `GET|HEAD` /api/admin/get-all-auctions
- **Action:** `App\Http\Controllers\AuctionController@adminGetAllAuctions`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`

### `GET|HEAD` /api/admin/get-auction-winners
- **Action:** `App\Http\Controllers\AuctionController@adminGetWinners`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`

### `GET|HEAD` /api/auctions
- **Action:** `App\Http\Controllers\AuctionController@getAllAuctions`
- **Middleware:** `api`

### `POST` /api/auctions
- **Action:** `App\Http\Controllers\AuctionController@createAuction`
- **Middleware:** `api`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `GET|HEAD` /api/auctions/history
- **Action:** `App\Http\Controllers\AuctionController@getAuctionHistory`
- **Middleware:** `api`

### `GET|HEAD` /api/auctions/{id}
- **Action:** `App\Http\Controllers\AuctionController@getAuctionById`
- **Middleware:** `api`

### `PUT` /api/auctions/{id}
- **Action:** `App\Http\Controllers\AuctionController@updateAuction`
- **Middleware:** `api`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `POST` /api/auctions/{id}/bids
- **Action:** `App\Http\Controllers\AuctionController@placeBid`
- **Middleware:** `api`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `PUT` /api/auctions/{id}/cancel
- **Action:** `App\Http\Controllers\AuctionController@cancelAuction`
- **Middleware:** `api`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `POST` /api/cancel-auction
- **Action:** `App\Http\Controllers\AuctionController@cancelAuction`
- **Middleware:** `api`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `POST` /api/create-auction
- **Action:** `App\Http\Controllers\AuctionController@createAuction`
- **Middleware:** `api`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `GET|HEAD` /api/get-all-auctions
- **Action:** `App\Http\Controllers\AuctionController@getAllAuctions`
- **Middleware:** `api`

### `GET|HEAD` /api/get-auction-by-id
- **Action:** `App\Http\Controllers\AuctionController@getAuctionById`
- **Middleware:** `api`

### `GET|HEAD` /api/get-auction-history
- **Action:** `App\Http\Controllers\AuctionController@getAuctionHistory`
- **Middleware:** `api`

### `GET|HEAD` /api/get-user-auctions
- **Action:** `App\Http\Controllers\AuctionController@getUserAuctions`
- **Middleware:** `api`

### `POST` /api/place-bid
- **Action:** `App\Http\Controllers\AuctionController@placeBid`
- **Middleware:** `api`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `POST` /api/update-auction
- **Action:** `App\Http\Controllers\AuctionController@updateAuction`
- **Middleware:** `api`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `GET|HEAD` /api/users/{id}/auctions
- **Action:** `App\Http\Controllers\AuctionController@getUserAuctions`
- **Middleware:** `api`

## ContactController

### `GET|HEAD` /api/admin/contacts
- **Action:** `App\Http\Controllers\ContactController@getAllContacts`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`

### `DELETE` /api/admin/contacts/{id}
- **Action:** `App\Http\Controllers\ContactController@deleteContact`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`

### `POST` /api/admin/delete-contact
- **Action:** `App\Http\Controllers\ContactController@deleteContact`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `GET|HEAD` /api/admin/get-all-contacts
- **Action:** `App\Http\Controllers\ContactController@getAllContacts`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`

### `POST` /api/contact.php
- **Action:** `App\Http\Controllers\ContactController@handleContact`
- **Middleware:** `api`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `POST` /api/contacts
- **Action:** `App\Http\Controllers\ContactController@handleContact`
- **Middleware:** `api`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

## AdminAuthController

### `POST` /api/admin/login
- **Action:** `App\Http\Controllers\AdminAuthController@login`
- **Middleware:** `api`
- **Request Payload / Data:**
  ```json
  {
    "email": "required|email",
    "password": "required",
  }
  ```

### `POST` /api/admin/logout
- **Action:** `App\Http\Controllers\AdminAuthController@logout`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

## NotificationController

### `POST` /api/admin/notifications/send
- **Action:** `App\Http\Controllers\NotificationController@sendMessage`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:**
  ```json
  {
    "title": "required|string|max:100",
    "message": "required|string|max:500",
    "image": "nullable|url|max:500",
  }
  ```

### `DELETE` /api/admin/notifications/{id}
- **Action:** `App\Http\Controllers\NotificationController@destroy`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`

### `GET|HEAD` /api/notifications
- **Action:** `App\Http\Controllers\NotificationController@index`
- **Middleware:** `api`
- **Request Payload / Data:**
  ```json
  {
    "title": "required|string|max:100",
    "message": "required|string|max:500",
    "image": "nullable|url|max:500",
  }
  ```

## Other

### `GET|HEAD` /api/admin/user
- **Action:** `Closure`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`

### `GET|HEAD` /api/login
- **Action:** `Closure`
- **Middleware:** `api`

## BlogController

### `GET|HEAD` /api/blogs
- **Action:** `App\Http\Controllers\BlogController@index`
- **Middleware:** `api`

### `POST` /api/blogs
- **Action:** `App\Http\Controllers\BlogController@store`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `GET|HEAD` /api/blogs.php
- **Action:** `App\Http\Controllers\BlogController@handleAction`
- **Middleware:** `api`

### `GET|HEAD` /api/blogs/{blog}
- **Action:** `App\Http\Controllers\BlogController@show`
- **Middleware:** `api`

### `PUT` /api/blogs/{blog}
- **Action:** `App\Http\Controllers\BlogController@update`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `DELETE` /api/blogs/{blog}
- **Action:** `App\Http\Controllers\BlogController@destroy`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`

## BrochureLeadController

### `POST` /api/brochure-leads
- **Action:** `App\Http\Controllers\BrochureLeadController@store`
- **Middleware:** `api`
- **Request Payload / Data:**
  ```json
  {
    "name": "required|string|max:255",
    "email": "required|email|max:255",
    "phone": "required|string|min:11",
    "property_id": "nullable",
  }
  ```

### `GET|HEAD` /api/brochure-leads
- **Action:** `App\Http\Controllers\BrochureLeadController@index`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:**
  ```json
  {
    "name": "required|string|max:255",
    "email": "required|email|max:255",
    "phone": "required|string|min:11",
    "property_id": "nullable",
  }
  ```

### `POST` /api/brochure-leads/export
- **Action:** `App\Http\Controllers\BrochureLeadController@export`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:**
  ```json
  {
    "start_id": "required|integer",
    "end_id": "required|integer|gte:start_id",
  }
  ```

## ConstructionProgressController

### `GET|HEAD` /api/construction-progress
- **Action:** `App\Http\Controllers\ConstructionProgressController@index`
- **Middleware:** `api, App\Http\Middleware\VerifyCustomToken`

### `GET|HEAD` /api/construction-progress/{id}
- **Action:** `App\Http\Controllers\ConstructionProgressController@show`
- **Middleware:** `api, App\Http\Middleware\VerifyCustomToken`

## DeleteAccountRequestController

### `POST` /api/delete-requests
- **Action:** `App\Http\Controllers\DeleteAccountRequestController@store`
- **Middleware:** `api`
- **Request Payload / Data:**
  ```json
  {
    "userId": "required|integer",
  }
  ```

### `GET|HEAD` /api/delete-requests
- **Action:** `App\Http\Controllers\DeleteAccountRequestController@index`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:**
  ```json
  {
    "userId": "required|integer",
  }
  ```

### `DELETE` /api/delete-requests/{id}
- **Action:** `App\Http\Controllers\DeleteAccountRequestController@destroy`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`

## ErpIntegrationController

### `GET|HEAD` /api/erp/brochure-leads
- **Action:** `App\Http\Controllers\ErpIntegrationController@getBrochureLeads`
- **Middleware:** `api, App\Http\Middleware\VerifyErpApiKey`
- **Request Payload / Data:**
  ```json
  {
    "start_id": "required|integer",
    "end_id": "required|integer|gte:start_id",
  }
  ```

### `POST` /api/erp/brochure-leads/export
- **Action:** `App\Http\Controllers\ErpIntegrationController@exportBrochureLeads`
- **Middleware:** `api, App\Http\Middleware\VerifyErpApiKey`
- **Request Payload / Data:**
  ```json
  {
    "start_id": "required|integer",
    "end_id": "required|integer|gte:start_id",
  }
  ```

### `GET|HEAD` /api/erp/forms
- **Action:** `App\Http\Controllers\ErpIntegrationController@getForms`
- **Middleware:** `api, App\Http\Middleware\VerifyErpApiKey`
- **Request Payload / Data:**
  ```json
  {
    "response_ids": "required|array",
  }
  ```

### `GET|HEAD` /api/erp/forms/{id}/responses
- **Action:** `App\Http\Controllers\ErpIntegrationController@getFormResponses`
- **Middleware:** `api, App\Http\Middleware\VerifyErpApiKey`
- **Request Payload / Data:**
  ```json
  {
    "response_ids": "required|array",
  }
  ```

### `POST` /api/erp/forms/{id}/responses/export
- **Action:** `App\Http\Controllers\ErpIntegrationController@exportFormResponses`
- **Middleware:** `api, App\Http\Middleware\VerifyErpApiKey`
- **Request Payload / Data:**
  ```json
  {
    "response_ids": "required|array",
  }
  ```

## FaqController

### `GET|HEAD` /api/faqs
- **Action:** `App\Http\Controllers\FaqController@index`
- **Middleware:** `api`
- **Request Payload / Data:**
  ```json
  {
    "category": "required|string|max:255",
    "question": "required|string|max:255",
    "answer": "required|string",
  }
  ```

### `POST` /api/faqs
- **Action:** `App\Http\Controllers\FaqController@store`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:**
  ```json
  {
    "category": "required|string|max:255",
    "question": "required|string|max:255",
    "answer": "required|string",
  }
  ```

### `PUT` /api/faqs/{id}
- **Action:** `App\Http\Controllers\FaqController@update`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:**
  ```json
  {
    "category": "string|max:255",
    "question": "string|max:255",
    "answer": "string",
  }
  ```

### `DELETE` /api/faqs/{id}
- **Action:** `App\Http\Controllers\FaqController@destroy`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`

## UserController

### `GET|POST|HEAD` /api/get-user.php
- **Action:** `App\Http\Controllers\UserController@handleAction`
- **Middleware:** `api`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `POST` /api/login
- **Action:** `App\Http\Controllers\UserController@authenticateUser`
- **Middleware:** `api`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `GET|HEAD` /api/users
- **Action:** `App\Http\Controllers\UserController@getAllUsers`
- **Middleware:** `api`

### `GET|HEAD` /api/users/email/{email}
- **Action:** `App\Http\Controllers\UserController@getUserByEmail`
- **Middleware:** `api`

### `GET|HEAD` /api/users/property/{propertyId}
- **Action:** `App\Http\Controllers\UserController@getUsersByProperty`
- **Middleware:** `api`

### `GET|HEAD` /api/users/{id}
- **Action:** `App\Http\Controllers\UserController@getUserById`
- **Middleware:** `api`

### `GET|HEAD` /api/users/{id}/flats
- **Action:** `App\Http\Controllers\UserController@getUserFlats`
- **Middleware:** `api`

## LiveStreamController

### `GET|HEAD` /api/live-streams
- **Action:** `App\Http\Controllers\LiveStreamController@index`
- **Middleware:** `api`
- **Request Payload / Data:**
  ```json
  {
    "title": "required|string|max:255",
    "description": "nullable|string",
    "thumbnail": "nullable|string",
  }
  ```

### `POST` /api/live-streams
- **Action:** `App\Http\Controllers\LiveStreamController@store`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:**
  ```json
  {
    "title": "required|string|max:255",
    "description": "nullable|string",
    "thumbnail": "nullable|string",
  }
  ```

### `POST` /api/live-streams/token
- **Action:** `App\Http\Controllers\LiveStreamController@generateToken`
- **Middleware:** `api`
- **Request Payload / Data:**
  ```json
  {
    "channel_name": "required|string",
    "uid": "nullable|integer",
  }
  ```

### `GET|HEAD` /api/live-streams/{id}
- **Action:** `App\Http\Controllers\LiveStreamController@show`
- **Middleware:** `api`
- **Request Payload / Data:**
  ```json
  {
    "title": "required|string|max:255",
    "description": "nullable|string",
    "thumbnail": "nullable|string",
  }
  ```

### `PUT` /api/live-streams/{id}/end
- **Action:** `App\Http\Controllers\LiveStreamController@end`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:**
  ```json
  {
    "channel_name": "required|string",
    "uid": "nullable|integer",
  }
  ```

### `PATCH` /api/live-streams/{id}/viewers
- **Action:** `App\Http\Controllers\LiveStreamController@updateViewers`
- **Middleware:** `api`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

## ProgressController

### `GET|HEAD` /api/progress
- **Action:** `App\Http\Controllers\ProgressController@index`
- **Middleware:** `api`

### `POST` /api/progress
- **Action:** `App\Http\Controllers\ProgressController@store`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `GET|HEAD` /api/progress/{progress}
- **Action:** `App\Http\Controllers\ProgressController@show`
- **Middleware:** `api`

### `PUT` /api/progress/{progress}
- **Action:** `App\Http\Controllers\ProgressController@update`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `DELETE` /api/progress/{progress}
- **Action:** `App\Http\Controllers\ProgressController@destroy`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`

## ProjectNoticeController

### `POST` /api/project-notices
- **Action:** `App\Http\Controllers\ProjectNoticeController@store`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:**
  ```json
  {
    "project_id": "required|integer",
    "title": "nullable|string|max:255",
    "description": "required|string",
    "image": "nullable|image|max:5120",
  }
  ```

### `DELETE` /api/project-notices/{id}
- **Action:** `App\Http\Controllers\ProjectNoticeController@destroy`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`

### `POST` /api/projects/notices/{id}/view
- **Action:** `App\Http\Controllers\ProjectNoticeController@recordView`
- **Middleware:** `api`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `GET|HEAD` /api/projects/{projectId}/notices
- **Action:** `App\Http\Controllers\ProjectNoticeController@index`
- **Middleware:** `api`
- **Request Payload / Data:**
  ```json
  {
    "project_id": "required|integer",
    "title": "nullable|string|max:255",
    "description": "required|string",
    "image": "nullable|image|max:5120",
  }
  ```

## ProjectController

### `GET|HEAD` /api/projects
- **Action:** `App\Http\Controllers\ProjectController@index`
- **Middleware:** `api`

### `GET|POST|HEAD` /api/projects.php
- **Action:** `App\Http\Controllers\ProjectController@handleAction`
- **Middleware:** `api`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `GET|HEAD` /api/projects/get-property-by-id
- **Action:** `App\Http\Controllers\ProjectController@getProjectById`
- **Middleware:** `api`

### `GET|HEAD` /api/projects/{slug}
- **Action:** `App\Http\Controllers\ProjectController@show`
- **Middleware:** `api`

## ThplFormPublicController

### `GET|HEAD` /api/public-forms/{slug}
- **Action:** `App\Http\Controllers\ThplFormPublicController@show`
- **Middleware:** `api`
- **Request Payload / Data:**
  ```json
  {
    "data_json": "required|array",
  }
  ```

### `POST` /api/public-forms/{slug}/submit
- **Action:** `App\Http\Controllers\ThplFormPublicController@submit`
- **Middleware:** `api`
- **Request Payload / Data:**
  ```json
  {
    "data_json": "required|array",
  }
  ```

## ReviewController

### `GET|HEAD` /api/reviews
- **Action:** `App\Http\Controllers\ReviewController@index`
- **Middleware:** `api`

### `POST` /api/reviews
- **Action:** `App\Http\Controllers\ReviewController@store`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `GET|HEAD` /api/reviews.php
- **Action:** `App\Http\Controllers\ReviewController@handleAction`
- **Middleware:** `api`

### `GET|HEAD` /api/reviews/{review}
- **Action:** `App\Http\Controllers\ReviewController@show`
- **Middleware:** `api`

### `PUT` /api/reviews/{review}
- **Action:** `App\Http\Controllers\ReviewController@update`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `DELETE` /api/reviews/{review}
- **Action:** `App\Http\Controllers\ReviewController@destroy`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`

## SliderController

### `GET|HEAD` /api/sliders
- **Action:** `App\Http\Controllers\SliderController@index`
- **Middleware:** `api`

### `POST` /api/sliders
- **Action:** `App\Http\Controllers\SliderController@store`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `GET|HEAD` /api/sliders/{slider}
- **Action:** `App\Http\Controllers\SliderController@show`
- **Middleware:** `api`

### `PUT` /api/sliders/{slider}
- **Action:** `App\Http\Controllers\SliderController@update`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `DELETE` /api/sliders/{slider}
- **Action:** `App\Http\Controllers\SliderController@destroy`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`

### `GET|HEAD` /api/slides.php
- **Action:** `App\Http\Controllers\SliderController@handleAction`
- **Middleware:** `api`

## ThplFormController

### `GET|HEAD` /api/tphl-forms/forms
- **Action:** `App\Http\Controllers\ThplFormController@index`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:form_users`
- **Request Payload / Data:**
  ```json
  {
    "campaign_name": "required|string",
    "description": "nullable|string",
    "header_image": "nullable|image|max:5120",
    "fields_json": "nullable",
  }
  ```

### `POST` /api/tphl-forms/forms
- **Action:** `App\Http\Controllers\ThplFormController@store`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:form_users`
- **Request Payload / Data:**
  ```json
  {
    "campaign_name": "required|string",
    "description": "nullable|string",
    "header_image": "nullable|image|max:5120",
    "fields_json": "nullable",
  }
  ```

### `GET|HEAD` /api/tphl-forms/forms/{form}
- **Action:** `App\Http\Controllers\ThplFormController@show`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:form_users`
- **Request Payload / Data:**
  ```json
  {
    "campaign_name": "sometimes|string",
    "description": "nullable|string",
    "header_image": "nullable|image|max:5120",
    "fields_json": "sometimes",
  }
  ```

### `PUT|PATCH` /api/tphl-forms/forms/{form}
- **Action:** `App\Http\Controllers\ThplFormController@update`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:form_users`
- **Request Payload / Data:**
  ```json
  {
    "campaign_name": "sometimes|string",
    "description": "nullable|string",
    "header_image": "nullable|image|max:5120",
    "fields_json": "sometimes",
  }
  ```

### `DELETE` /api/tphl-forms/forms/{form}
- **Action:** `App\Http\Controllers\ThplFormController@destroy`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:form_users`

### `GET|HEAD` /api/tphl-forms/forms/{id}/responses
- **Action:** `App\Http\Controllers\ThplFormController@responses`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:form_users`
- **Request Payload / Data:**
  ```json
  {
    "response_ids": "required|array",
  }
  ```

### `POST` /api/tphl-forms/forms/{id}/responses/export
- **Action:** `App\Http\Controllers\ThplFormController@exportResponses`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:form_users`
- **Request Payload / Data:**
  ```json
  {
    "response_ids": "required|array",
  }
  ```

## ThplFormAuthController

### `POST` /api/tphl-forms/login
- **Action:** `App\Http\Controllers\ThplFormAuthController@login`
- **Middleware:** `api`
- **Request Payload / Data:**
  ```json
  {
    "email": "required|email",
    "password": "required",
  }
  ```

### `POST` /api/tphl-forms/logout
- **Action:** `App\Http\Controllers\ThplFormAuthController@logout`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:form_users`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `GET|HEAD` /api/tphl-forms/me
- **Action:** `App\Http\Controllers\ThplFormAuthController@me`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:form_users`

## UploadController

### `POST` /api/upload
- **Action:** `App\Http\Controllers\UploadController@upload`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:**
  ```json
  {
    "folder": "nullable|string",
  }
  ```

## WishlistController

### `GET|HEAD` /api/users/{userId}/wishlist
- **Action:** `App\Http\Controllers\WishlistController@index`
- **Middleware:** `api, App\Http\Middleware\VerifyCustomToken`

### `POST` /api/users/{userId}/wishlist
- **Action:** `App\Http\Controllers\WishlistController@store`
- **Middleware:** `api, App\Http\Middleware\VerifyCustomToken`
- **Request Payload / Data:**
  ```json
  {
    "propertyId": "required",
  }
  ```

### `DELETE` /api/users/{userId}/wishlist
- **Action:** `App\Http\Controllers\WishlistController@clear`
- **Middleware:** `api, App\Http\Middleware\VerifyCustomToken`

### `DELETE` /api/users/{userId}/wishlist/{propertyId}
- **Action:** `App\Http\Controllers\WishlistController@destroy`
- **Middleware:** `api, App\Http\Middleware\VerifyCustomToken`

## VirtualTourController

### `GET|HEAD` /api/virtual-tour.php
- **Action:** `App\Http\Controllers\VirtualTourController@handleAction`
- **Middleware:** `api`

### `GET|HEAD` /api/virtual-tours
- **Action:** `App\Http\Controllers\VirtualTourController@index`
- **Middleware:** `api`

### `POST` /api/virtual-tours
- **Action:** `App\Http\Controllers\VirtualTourController@store`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `GET|HEAD` /api/virtual-tours/{virtual_tour}
- **Action:** `App\Http\Controllers\VirtualTourController@show`
- **Middleware:** `api`

### `PUT` /api/virtual-tours/{virtual_tour}
- **Action:** `App\Http\Controllers\VirtualTourController@update`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`
- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*

### `DELETE` /api/virtual-tours/{virtual_tour}
- **Action:** `App\Http\Controllers\VirtualTourController@destroy`
- **Middleware:** `api, Illuminate\Auth\Middleware\Authenticate:sanctum`

