import { RouterModule, Routes } from '@angular/router';
import { RestaurantCartComponent } from './restaurant-cart/restaurant-cart.component';
import { ViewLoginErrorComponent } from './view-login-error/view-login-error.component';
import { LoginComponent } from './login/login.component';
import { RoomPageComponent } from './room-page/room-page.component';
import { RestaurantComponent } from './restaurant/restaurant.component';
import { NgModule } from '@angular/core';



export const routes: Routes = [
    {path:'',redirectTo:'/login',pathMatch:'full'},
    {path:'login', component:LoginComponent},
    {path:'roomPage',component:RoomPageComponent},
    {path:'restaurant',component:RestaurantComponent},
    {path:'cart',component:RestaurantCartComponent},
    {path:'loginError',component:ViewLoginErrorComponent}];

@NgModule({
    imports: [RouterModule.forRoot(routes, { useHash: true })],
    exports: [RouterModule],
    })

export class AppRoutingModule {}
