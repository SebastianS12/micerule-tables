<?php

Route::post(EntryBookController::class, "editPlacement", "editPlacement", ["eventPostID", "placementNumber", "indexID", "entryID", "prizeID"], RoutePermission::editPlacement(...));
Route::post(EntryBookController::class, "editAwards", "editAwards", ["eventPostID", "prizeID", "challengeIndexID", "oaChallengeIndexID"], RoutePermission::eventSecretary(...));
Route::post(EntryBookController::class, "addEntry", "addEntry", ["eventPostID", "userName", "classIndexID"], RoutePermission::eventSecretary(...));
Route::put(EntryBookController::class, "editAbsent", "editAbsent", ["entryID"], RoutePermission::editAbsent(...));
Route::put(EntryBookController::class, "editVarietyName", "editVarietyName", ["eventPostID", "entryID", "varietyName"], RoutePermission::editVarietyName(...));
Route::get(EntryBookController::class, "getSelectOptions", "getSelectOptions", ["eventPostID"]);
Route::put(EntryBookController::class, "moveEntry", "moveEntry", ["eventPostID", "entryID", "newClassIndexID"], RoutePermission::editEntry(...));
Route::delete(EntryBookController::class, "deleteEntry", "deleteEntry", ["eventPostID", "entryID"], RoutePermission::editEntry(...));

Route::get(ShowClassesController::class, "getClassSelectOptionsHtml", "getClassSelectOptionsHtml", ["sectionName", "locationID"]);
Route::post(ShowClassesController::class, "addClass", "addClass", ["locationID", "className", "section"], RoutePermission::locationSecretary(...));
Route::post(ShowClassesController::class, "swapClasses", "swapClasses", ["locationID", "firstClassID", "secondClassID"], RoutePermission::swapClasses(...));
Route::delete(ShowClassesController::class, "deleteClass", "deleteClass", ["classID", "locationID", "sectionName"], RoutePermission::editClass(...));

Route::put(EntrySummaryController::class, "setAllAbsent", "setAllAbsent", ["eventPostID", "absent", "userName"], RoutePermission::eventSecretary(...));

Route::post(JudgesReportController::class, "generalComment", "submitGeneralComment", ["eventPostID", "commentID", "judgeID", "comment"], RoutePermission::submitGeneralComment(...));
Route::post(JudgesReportController::class, "classReport", "submitClassReport", ["eventPostID", "commentID", "indexID", "comment", "placementReports"], RoutePermission::submitClassReport(...));

Route::post(ShowOptionsController::class, "locationSettings", "saveShowOptions", ["id", "locationID", "allowOnlineRegistrations", "registrationFee", "firstPrize", "secondPrize", "thirdPrize", "allowUnstandardised", "allowJunior", "allowAuction", "pmBiSec", "pmBoSec", "pmBIS", "pmBOA", "auctionFee"], RoutePermission::editLocationSettings(...));

Route::put(PrizeCardsController::class, "moveToUnprinted", "moveToUnprinted", ["placementID", "prizeID"], RoutePermission::moveToUnprinted(...));
Route::put(PrizeCardsController::class, "printAll", "printAll", ["prizeCardsData"], RoutePermission::printPrizeCards(...));

Route::post(RegistrationTablesController::class, "registrations", "register", ["eventPostID", "classRegistrations", "userName"], RoutePermission::register(...));
Route::get(RegistrationTablesController::class, "registrations", "updateRegistrationTables", ["eventPostID", "fancierName"]);

Route::post(ShowReportPostController::class, "showPost", "createPost", ["eventPostID"], RoutePermission::administrator(...));

Route::get(AdminTabsController::class, "adminTabs", "getViewHtml", ["eventPostID"]);

Route::delete(OfficesController::class, "offices", "unassign", ["office", "userID"], RoutePermission::administrator(...));
