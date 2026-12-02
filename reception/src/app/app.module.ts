import { NgModule } from '@angular/core';
import { BrowserModule } from '@angular/platform-browser';
import { AppRoutingModule } from './app-routing.module';
import { AppComponent } from './app.component';
//--------Additional imports--------
import { AngularFireMessagingModule } from '@angular/fire/compat/messaging';
import { AngularFireDatabaseModule } from '@angular/fire/compat/database';
import { AngularFireAuthModule } from '@angular/fire/compat/auth';
import { AngularFireModule } from '@angular/fire/compat';
import { MatCheckboxModule } from '@angular/material/checkbox';
import { MatGridListModule } from '@angular/material/grid-list';
import { MatRadioModule } from '@angular/material/radio';
import { NgxPrintModule } from 'ngx-print';
import { MatTabsModule } from '@angular/material/tabs';
import { AngularFirestore } from '@angular/fire/compat/firestore';
import { AngularFireStorageModule } from '@angular/fire/compat/storage';
import { MatTreeModule } from '@angular/material/tree';
import { MatDatepickerModule } from '@angular/material/datepicker';
import { MatNativeDateModule } from '@angular/material/core';
import { MatProgressSpinnerModule } from '@angular/material/progress-spinner';
import { MatCardModule } from '@angular/material/card';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MAT_DIALOG_DATA } from '@angular/material/dialog';
import { ReactiveFormsModule } from '@angular/forms';
import { FormsModule } from '@angular/forms';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatSelectModule } from '@angular/material/select';
import { MatIconModule } from '@angular/material/icon';
import { MatBadgeModule } from '@angular/material/badge';
import { RouterModule, Routes } from '@angular/router';
import { MatInputModule } from '@angular/material/input';
import { MAT_DIALOG_DEFAULT_OPTIONS } from '@angular/material/dialog';
import { BrowserAnimationsModule } from '@angular/platform-browser/animations'
import { HttpClientModule, HTTP_INTERCEPTORS } from '@angular/common/http';
import { ApiInterceptor } from './api.interceptor';
import { MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { CommonModule } from '@angular/common';
import { AsyncPipe } from '../../node_modules/@angular/common';
import { Component, OnInit, Input, EventEmitter } from '@angular/core';
import { AddBuildingDialogComponent } from './Dialogs/add-building-dialog/add-building-dialog.component';


import { LoginPageComponent } from './Pages/login-page/login-page.component';
import { MessageDialogComponent } from './Dialogs/message-dialog/message-dialog.component';
import { MainPageComponent } from './Pages/main-page/main-page.component';
//import { GetOrdersService } from './get-orders.service';
import { AddUserComponent } from './add-user/add-user.component';
import { UserDialogComponent } from './user-dialog/user-dialog.component';
import { RemoveUserComponent } from './remove-user/remove-user.component';
import { AllUserComponent } from './all-users/all-user.component';
import { AddMenuComponent } from './add-Menu/add-menu.component';
import { AddMealComponent } from './add-Meal/add-meal.component';
import { ShellComponent } from './shell/shell.component'
import { IntroComponent } from  './Components/intro/intro.component'
import { LoadingDialogComponent } from './Dialogs/loading-dialog/loading-dialog.component';
import { ConfermationDialogComponent } from './Dialogs/confermation-dialog/confermation-dialog.component';
import { OrdersSearchComponent } from './orders-search/orders-search.component';
import { ReservationsComponent } from './reservations/reservations.component';
import { RatingDialogComponent } from './rating-dialog/rating-dialog.component';
import { UpcomingReservationsComponent } from './upcoming-reservations/upcoming-reservations.component';
import { PmsReviewComponent } from './pms-review/pms-review.component';
import { DialogRoomComponent } from './dialog-room/dialog-room.component';
import { CoffeShopManagerComponent } from './coffe-shop-manager/coffe-shop-manager.component';
import { AddCoffeeShopMenuComponent } from './add-coffee-shop-menu/add-coffee-shop-menu.component';
import { RoomCleanupComponent } from './room-cleanup/room-cleanup.component';
import { RoomCheckoutComponent } from './room-checkout/room-checkout.component';
import { RoomRoomserviceComponent } from './room-roomservice/room-roomservice.component';
import { RoomRestaurantComponent } from './room-restaurant/room-restaurant.component';
import { RoomSosComponent } from './room-sos/room-sos.component';
import { LaundryManagerComponent } from './laundry-manager/laundry-manager.component';
import { AddCoffeeshopItemComponent } from './add-coffeeshop-item/add-coffeeshop-item.component';
import { AddLaundryItemComponent } from './add-laundry-item/add-laundry-item.component';
import { SuiteForSuitesComponent } from './suite-for-suites/suite-for-suites.component';
import { CheckOutComponent } from './check-out/check-out.component';
import { SearchOrderByRoomComponent } from './search-order-by-room/search-order-by-room.component';
import { SearchBySuiteComponent } from './search-by-suite/search-by-suite.component';
import { SearchOrdersByFloorComponent } from './search-orders-by-floor/search-orders-by-floor.component';
import { SearchOrdersByBuildingComponent } from './search-orders-by-building/search-orders-by-building.component';
import { SearchOrdersByReservationComponent } from './search-orders-by-reservation/search-orders-by-reservation.component';
import { SearchOrdersByOrderTypeComponent } from './search-orders-by-order-type/search-orders-by-order-type.component';
import { BokingClientSearchComponent } from './boking-client-search/boking-client-search.component';
import { AddNewClientComponent } from './add-new-client/add-new-client.component';
import { SearchByClientComponent } from './search-by-client/search-by-client.component';
import { ModifyLaundryItemComponent } from './modify-laundry-item/modify-laundry-item.component';
import { TempSetpointDialogComponent } from './temp-setpoint-dialog/temp-setpoint-dialog.component';
import { SetpointIntervalComponent } from './setpoint-interval/setpoint-interval.component';
import { SetDoorWarningComponent } from './set-door-warning/set-door-warning.component';
import { AddOtherInvoiceComponent } from './add-other-invoice/add-other-invoice.component';
import { ThemeDialogComponent } from './theme-dialog/theme-dialog.component';
import { ModifyLogoComponent } from './modify-logo/modify-logo.component';
import { SetCheckinModeDurationComponent } from './set-checkin-mode-duration/set-checkin-mode-duration.component';
import { SetCheckoutModeDurationComponent } from './set-checkout-mode-duration/set-checkout-mode-duration.component';
import { WelcomeMessageDialogComponent } from './welcome-message-dialog/welcome-message-dialog.component';
import { ModifyMealComponent } from './modify-meal/modify-meal.component';
import { ShowFullImageComponent } from './show-full-image/show-full-image.component';
import { ModifyCoffeeshopMealComponent } from './modify-coffeeshop-meal/modify-coffeeshop-meal.component';
import { DoorOpensByRoomComponent } from './door-opens-by-room/door-opens-by-room.component';
import { DoorOpensByUserComponent } from './door-opens-by-user/door-opens-by-user.component';
import { AdditionalRoomsComponent } from './additional-rooms/additional-rooms.component';
import { SelectSuiteRoomComponent } from './select-suite-room/select-suite-room.component';
import { RoomForSuiteComponent } from './room-for-suite/room-for-suite.component';
import { RoomForOrdersComponent } from './room-for-orders/room-for-orders.component';
import { AddFacilityDialogComponent } from './Dialogs/add-facility-dialog/add-facility-dialog.component';
import { AddFacilityTypeDialogComponent } from './Dialogs/add-facility-type-dialog/add-facility-type-dialog.component';
import { RestaurantManagerComponent } from './restaurant-manager/restaurant-manager.component';
import { BookRoomComponent } from './book-room/book-room.component';
import { SuitesComponent } from './suites/suites.component';
import { AddSuiteComponent } from './add-suite/add-suite.component';
import { SuiteElementComponent } from './suite-element/suite-element.component';
import { RoomsComponent } from './rooms/rooms.component';
import { RoomDialogComponent } from './room-dialog/room-dialog.component';
import { AddRoomComponent } from './add-room/add-room.component';
import { BuildingComponent } from './building/building.component';
import { ModifyBuildingComponent } from './modify-building/modify-building.component';
import { FloorsComponent } from './floors/floors.component';
import { AddFloorRoomsComponent } from './add-floor-rooms/add-floor-rooms.component';
import { AddFloorComponent } from './add-floor/add-floor.component';
import { RoomTypesComponent } from './room-types/room-types.component';
import { AddRoomTypeDialogComponent } from './Dialogs/add-room-type-dialog/add-room-type-dialog.component';
import { ModifyRoomTypeDialogComponent } from './modify-room-type-dialog/modify-room-type-dialog.component';
import { RoomDevicesComponent } from './roomDevices/room-Devices.component';
import { RoomCurtainComponent } from './room-curtain/room-curtain.component';
import { RoomDoorComponent } from './room-door/room-door.component';
import { ChangePasswordComponent } from './change-password/change-password.component';
import { RoomComponent } from './room/room.component';
import { environment } from 'src/enviroments/environment.prod';
import { MessagingService } from './service/messaging.service';
import { MatButtonModule } from '@angular/material/button';
import { ModifyUserComponent } from './modify-user/modify-user.component';
import { SmallRoomComponent } from './small-room/small-room.component';
import { ModifyControlComponent } from './modify-control/modify-control.component';
import { ProjectSettingsComponent } from './project-settings/project-settings.component';
import { SetServerDevicesComponent } from './set-server-devices/set-server-devices.component';
import { DeviceMonitorComponent } from './device-monitor/device-monitor.component';
import { AssistantSettingsComponent } from './assistant-settings/assistant-settings.component';
import { MaintenanceRequestsComponent } from './maintenance-requests/maintenance-requests.component';
import { ModifyServerdeviceControlComponent } from './modify-serverdevice-control/modify-serverdevice-control.component';
import { HashLocationStrategy, LocationStrategy } from '@angular/common';
import { SendMessageDialogComponent } from './send-message-dialog/send-message-dialog.component';
import { ClientsComponent } from './clients/clients.component';
import { FormPageComponent } from './form-page/form-page.component';
import { ModifyClientComponent } from './modify-client/modify-client.component';
import { ExtendStayComponent } from './extend-stay/extend-stay.component';
import {NgxMaterialTimepickerModule} from 'ngx-material-timepicker';
import {MatExpansionModule} from '@angular/material/expansion';
import { GatewayStatusComponent } from './gateway-status/gateway-status.component';
import { LockBatteryAndSensorStatusComponent } from './lock-battery-and-sensor-status/lock-battery-and-sensor-status.component';
import { IssueCardDialogComponent } from './issue-card-dialog/issue-card-dialog.component';
import { ReadCardDialogComponent } from './read-card-dialog/read-card-dialog.component';
import { SelectMyCardIssuerComponent } from './select-my-card-issuer/select-my-card-issuer.component';
import { HomeButtonComponent } from './Components/FilterButtons/home-button/home-button.component';
import { VacantButtonComponent } from './Components/FilterButtons/vacant-button/vacant-button.component';
import { OccupiedButtonComponent } from './Components/FilterButtons/occupied-button/occupied-button.component';
import { OutOfServiceButtonComponent } from './Components/FilterButtons/out-of-service-button/out-of-service-button.component';
import { PreparingRequiredButtonComponent } from './Components/FilterButtons/preparing-required-button/preparing-required-button.component';
import { DevicesButtonComponent } from './Components/FilterButtons/devices-button/devices-button.component';
import { ServicesButtonComponent } from './Components/FilterButtons/services-button/services-button.component';
import { SOSButtonComponent } from './Components/FilterButtons/sosbutton/sosbutton.component';
import { MenuButtonComponent } from './Components/MenuButtons/menu-button/menu-button.component';
import { MoodsManagerComponent } from './Pages/moods-manager/moods-manager.component';
import { RoomForMoodsComponent } from './Components/room-for-moods/room-for-moods.component';
import { MoodUnitComponent } from './Components/mood-unit/mood-unit.component';
import { ViewMoodComponent } from './Dialogs/view-mood/view-mood.component';
import {MatPaginatorModule} from '@angular/material/paginator';


@NgModule({
  declarations: [
    AppComponent,
    LoginPageComponent,
    MessageDialogComponent,
    MainPageComponent,
    AddUserComponent,
    UserDialogComponent,
    RemoveUserComponent,
    AllUserComponent,
    AddMenuComponent,
    AddMealComponent,
    IntroComponent,
    ShellComponent,
    LoadingDialogComponent,
    ConfermationDialogComponent,
    OrdersSearchComponent,
    ChangePasswordComponent,
    RoomComponent,
    RoomDevicesComponent,
    RoomCurtainComponent,
    RoomDoorComponent,
    BuildingComponent,
    AddBuildingDialogComponent,
    ModifyBuildingComponent,
    FloorsComponent,
    AddFloorRoomsComponent,
    AddFloorComponent,
    RoomTypesComponent,
    AddRoomTypeDialogComponent,
    ModifyRoomTypeDialogComponent,
    RoomsComponent,
    RoomDialogComponent,
    AddRoomComponent,
    BookRoomComponent,
    SuitesComponent,
    AddSuiteComponent,
    SuiteElementComponent,
    AdditionalRoomsComponent,
    SelectSuiteRoomComponent,
    RoomForSuiteComponent,
    RoomForOrdersComponent,
    AddFacilityDialogComponent,
    AddFacilityTypeDialogComponent,
    RestaurantManagerComponent,
    CoffeShopManagerComponent,
    AddCoffeeShopMenuComponent,
    RoomCleanupComponent,
    RoomCheckoutComponent,
    RoomRoomserviceComponent,
    RoomRestaurantComponent,
    RoomSosComponent,
    LaundryManagerComponent,
    AddCoffeeshopItemComponent,
    AddLaundryItemComponent,
    SuiteForSuitesComponent,
    CheckOutComponent,
    SearchOrderByRoomComponent,
    SearchBySuiteComponent,
    SearchOrdersByFloorComponent,
    SearchOrdersByBuildingComponent,
    SearchOrdersByReservationComponent,
    SearchOrdersByOrderTypeComponent,
    BokingClientSearchComponent,
    AddNewClientComponent,
    SearchByClientComponent,
    ModifyLaundryItemComponent,
    TempSetpointDialogComponent,
    SetpointIntervalComponent,
    SetDoorWarningComponent,
    AddOtherInvoiceComponent,
    ThemeDialogComponent,
    ModifyLogoComponent,
    SetCheckinModeDurationComponent,
    SetCheckoutModeDurationComponent,
    WelcomeMessageDialogComponent,
    ModifyMealComponent,
    ShowFullImageComponent,
    ModifyCoffeeshopMealComponent,
    DoorOpensByRoomComponent,
    DoorOpensByUserComponent,
    ReservationsComponent,
    RatingDialogComponent,
    UpcomingReservationsComponent,
    PmsReviewComponent,
    DialogRoomComponent,
    ModifyUserComponent,
    SmallRoomComponent,
    ModifyControlComponent,
    ProjectSettingsComponent,
    SetServerDevicesComponent,
    DeviceMonitorComponent,
    MaintenanceRequestsComponent,
    AssistantSettingsComponent,
    ModifyServerdeviceControlComponent,
    SendMessageDialogComponent,
    ClientsComponent,
    FormPageComponent,
    ModifyClientComponent,
    ExtendStayComponent,
    GatewayStatusComponent,
    LockBatteryAndSensorStatusComponent,
    IssueCardDialogComponent,
    ReadCardDialogComponent,
    SelectMyCardIssuerComponent,
    HomeButtonComponent,
    VacantButtonComponent,
    OccupiedButtonComponent,
    OutOfServiceButtonComponent,
    PreparingRequiredButtonComponent,
    DevicesButtonComponent,
    ServicesButtonComponent,
    SOSButtonComponent,
    MenuButtonComponent,
    MoodsManagerComponent,
    RoomForMoodsComponent,
    MoodUnitComponent,
    ViewMoodComponent,
  ],
  imports: [
    BrowserModule,
    AppRoutingModule,
    HttpClientModule,
    MatDialogModule,
    MatBadgeModule,
    MatFormFieldModule,
    MatSelectModule,
    MatIconModule,
    MatCardModule,
    MatInputModule,
    MatTabsModule,
    MatRadioModule,
    MatGridListModule,
    MatCheckboxModule,
    MatProgressBarModule,
    MatProgressSpinnerModule,
    MatNativeDateModule,
    MatTreeModule,
    AngularFireDatabaseModule,
    AngularFireStorageModule,
    MatFormFieldModule,
    MatDatepickerModule,
    AngularFireAuthModule,
    AngularFireMessagingModule,
    ReactiveFormsModule,
    FormsModule,
    NgxPrintModule,
    CommonModule,
    MatButtonModule,
    MatExpansionModule,
    AngularFireModule.initializeApp(environment.firebase),
    BrowserAnimationsModule,
    NgxMaterialTimepickerModule,
    MatPaginatorModule,
    RouterModule.forRoot([
      { path: '', redirectTo: '/login', pathMatch: 'full' }, 
      { path: 'intro', component: IntroComponent }, 
      { path: 'login', component: LoginPageComponent }, 
      { path: '', component: ShellComponent, children: [
        { path: 'mainPage', component: MainPageComponent }, 
        { path: 'addUser', component: AddUserComponent }, 
        { path: 'removeUser', component: RemoveUserComponent }, 
        { path: 'allUsers', component: AllUserComponent }, 
        { path: 'addMenu', component: AddMenuComponent }, 
        { path: 'addMeal', component: AddMealComponent },
        { path: 'orderssearch', component: OrdersSearchComponent }, 
        { path: 'changepassword', component: ChangePasswordComponent }, 
        { path: 'buildings', component: BuildingComponent },
        { path: 'floors', component: FloorsComponent }, 
        { path: 'roomTypes', component: RoomTypesComponent }, 
        { path: 'rooms', component: RoomsComponent }, 
        { path: 'suites', component: SuitesComponent }, 
        { path: 'restaurantManager', component: RestaurantManagerComponent },
        { path: 'coffeeShop', component: CoffeShopManagerComponent }, 
        { path: 'laundryManager', component: LaundryManagerComponent }, 
        { path: 'searchByRoom', component: SearchOrderByRoomComponent }, 
        { path: 'searchBySuite', component: SearchBySuiteComponent }, 
        { path: 'searchByFloor', component: SearchOrdersByFloorComponent },
        { path: 'searchByBuilding', component: SearchOrdersByBuildingComponent }, 
        { path: 'searchByReservation', component: SearchOrdersByReservationComponent }, 
        { path: 'searchByType', component: SearchOrdersByOrderTypeComponent }, 
        { path: 'searchByClient', component: SearchByClientComponent }, 
        { path: 'DoorOpensByRoom', component: DoorOpensByRoomComponent }, 
        { path: 'DoorOpensByUser', component: DoorOpensByUserComponent }, 
        { path: 'reservations', component: ReservationsComponent },
        { path: 'form', component: FormPageComponent },
        { path: 'upcomingReservations', component: UpcomingReservationsComponent },
        { path: 'pmsReview', component: PmsReviewComponent },
        { path: 'guestsRating', component: RatingDialogComponent },
        { path: 'setProjectSettings', component:ProjectSettingsComponent},
        { path: 'controlDevices', component: SetServerDevicesComponent },
        { path: 'deviceMonitor', component: DeviceMonitorComponent },
        { path: 'guestAssistant', component: AssistantSettingsComponent },
        { path: 'maintenanceRequests', component: MaintenanceRequestsComponent },
        { path: 'clients', component:ClientsComponent},
        { path: 'moodsManager' ,component:MoodsManagerComponent}
      ] }]),
  ],
  providers: [
    { provide: HTTP_INTERCEPTORS, useClass: ApiInterceptor, multi: true },
    AngularFirestore, 
    MessagingService, 
    { provide: MAT_DIALOG_DATA, useValue: {} },
    {provide: LocationStrategy, useClass: HashLocationStrategy}
    ,{ provide: MatDialogRef, useValue: {} }, 
    AddBuildingDialogComponent, 
    LoginPageComponent, 
    MessageDialogComponent, 
    MainPageComponent, UserDialogComponent, AsyncPipe, { provide: MAT_DIALOG_DEFAULT_OPTIONS, useValue: { hasBackdrop: false } }],
  bootstrap: [AppComponent]
})
export class AppModule { }
